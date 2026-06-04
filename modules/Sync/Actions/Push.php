<?php

namespace Modules\Sync\Actions;

use Illuminate\Http\Request;
use Modules\Report\Report;
use Modules\Report\ReportLine;
use Modules\Report\ReportLineMaterial;
use Modules\Sync\Exceptions\ContractSuspendedException;
use Modules\Sync\Synchronization;
use Modules\Tenant\Tenant;
use MongoDB\Laravel\Eloquent\Model;

class Push
{
    protected array $data = [];

    /**
     * Items that were rejected by the multi-tier guard, grouped by reason.
     * Structured as: [ ['table' => ..., 'id' => ..., 'reason' => ...], ... ]
     */
    protected array $rejected = [];

    /**
     * Items that were accepted and upserted, grouped by table.
     * Structured as: [ 'reports' => ['id1', 'id2'], 'farms' => [...], ... ]
     */
    protected array $accepted = [];

    public function fromRequest(Request $request): self
    {
        $this->data = $this->normalizePushPayload($request->all());
        return $this;
    }

    /**
     * O app (sync.ts) envia o corpo como ARRAY de objetos de uma chave —
     *   Object.entries(tablesData).map(([t, rows]) => ({ [t]: rows }))
     *   => [ {"farms": [...]}, {"reports": [...]} ]
     * enquanto chamadas internas e os testes usam o shape OBJETO
     *   { "farms": [...], "reports": [...] }.
     *
     * O antigo `$request->only(config('sync.push'))` só enxerga chaves no
     * top-level; num array indexado as chaves são 0,1,2… e o resultado vinha
     * vazio — o push devolvia 200 mas não gravava nada (causa do bug "tenant
     * com 0 reports/farms + 422 no upload de imagem de galeria"). Normalizamos
     * ambos os shapes para objeto e mantemos apenas as tabelas pushable.
     */
    protected function normalizePushPayload(array $body): array
    {
        if (array_is_list($body)) {
            $merged = [];
            foreach ($body as $entry) {
                if (is_array($entry)) {
                    $merged = array_merge($merged, $entry);
                }
            }
            $body = $merged;
        }

        return array_intersect_key($body, array_flip(config('sync.push')));
    }

    /**
     * @return array{synchronization: ?Synchronization, accepted: array, rejected: array}
     */
    public function executeWithReport(array $data = []): array
    {
        $synchronization = $this->execute($data);

        return [
            'synchronization' => $synchronization,
            'accepted' => $this->accepted,
            'rejected' => $this->rejected,
        ];
    }

    public function execute(array $data = []): ?Synchronization
    {
        $this->data = array_merge($this->data, $data);
        $this->rejected = [];
        $this->accepted = [];
        $reportIdsToProcess = [];
        $materialsByLine = [];

        /** @var Tenant $tenant */
        $tenant = auth()->user();

        // === Multi-tier guard: pre-flight contract gate =================
        // A suspended or expired contract blocks every push unless the
        // tenant has an active RevenueCat subscription as a fallback.
        $this->assertContractNotSuspended($tenant);

        // === Multi-tier guard: enforce free report_limit ================
        // Filter reports BEFORE the transaction so rejected items never
        // touch the database.
        if (isset($this->data['reports']) && is_array($this->data['reports'])) {
            $this->data['reports'] = $this->enforceReportQuota($tenant, $this->data['reports']);
        }

        $synchronization = \DB::transaction(function() use (&$reportIdsToProcess, &$materialsByLine, $tenant): ?Synchronization {
            $syncedAt = now()->toISOString();
            $ownerTenantId = $tenant->ownerTenantId();

            foreach ($this->data as $table => $items) {
                /** @var Model $model */
                $model = app($this->resolveModels($table));

                foreach ($items as $item) {
                    if (! isset($item['_id'])) {
                        continue;
                    }

                    // === Multi-tier guard: force ownership ==============
                    // Silently discard any tenant_id / ownership field the
                    // app may have sent and rewrite server-side. Prevents
                    // cross-tenant leakage and guarantees correct
                    // multi-tier attribution.
                    $item = $this->normalizeOwnership($item, $tenant, $ownerTenantId);

                    $item['synced_at'] = $syncedAt;

                    $model->newQuery()->upsert($item, '_id');

                    $this->accepted[$table] ??= [];
                    $this->accepted[$table][] = (string) $item['_id'];

                    if ($model instanceof Report) {
                        $reportIdsToProcess[] = (string) $item['_id'];
                    }

                    if ($model instanceof ReportLineMaterial
                        && isset($item['report_line_id'], $item['material_id'])) {
                        $materialsByLine[(string) $item['report_line_id']][] = (string) $item['material_id'];
                    }
                }
            }

            return $this->createSynchronization($syncedAt);
        });

        // Reconcilia o array embutido da relação ReportLine::materials()
        // (belongsToMany do mongodb/laravel-mongodb) a partir dos pivots
        // sincronizados. O app envia `report_line_materials` como collection
        // separada, mas a relação — e portanto o admin, o ReportLineResource e
        // o PDF (materials_names) — lê de um array embutido no documento. Sem
        // esta reconciliação, materiais sincronizados aparecem como
        // "Sem materiais". Roda ANTES do evento que dispara a geração do PDF.
        foreach ($materialsByLine as $lineId => $materialIds) {
            ReportLine::find($lineId)?->materials()->sync(array_values(array_unique($materialIds)));
        }

        if (! empty($reportIdsToProcess)) {
            event('synchronization.pushed', compact('reportIdsToProcess'));
        }

        return $synchronization;
    }

    /**
     * Guard against syncing while a corporate contract is suspended or
     * expired. Exception: if the tenant has an active RC subscription it
     * falls back to the individual plan and the sync proceeds normally.
     */
    protected function assertContractNotSuspended(Tenant $tenant): void
    {
        $plan = $tenant->effectivePlan();

        if ($plan !== 'free') {
            return;
        }

        // Plan is free. Check if it fell to free because of a suspension
        // rather than genuinely being a free tenant.
        $blocked = in_array($tenant->contract_status, ['suspended', 'expired'], true);

        if (! $blocked && $tenant->isMember()) {
            $parent = $tenant->resolveParent();
            if ($parent !== null) {
                $blocked = in_array($parent->contract_status, ['suspended', 'expired'], true);
            }
        }

        if ($blocked && ! $tenant->hasActiveRevenuecatSubscription()) {
            throw new ContractSuspendedException();
        }
    }

    /**
     * Slice the incoming reports list to what the free plan still
     * allows. Everything above the remaining capacity is returned in
     * $this->rejected with reason=limit_exceeded.
     *
     * Tenants on corporate or individual plans skip this entirely.
     */
    protected function enforceReportQuota(Tenant $tenant, array $reports): array
    {
        $plan = $tenant->effectivePlan();

        if ($plan === 'corporate' || $plan === 'individual') {
            return $reports;
        }

        $limit = $tenant->report_limit ?? 3;
        $existing = Report::where('created_by_tenant_id', $tenant->id)->count();
        $remaining = max(0, $limit - $existing);

        if (count($reports) <= $remaining) {
            return $reports;
        }

        $accepted = array_slice($reports, 0, $remaining);
        $rejectedItems = array_slice($reports, $remaining);

        foreach ($rejectedItems as $item) {
            $this->rejected[] = [
                'table' => 'reports',
                'id' => $item['_id'] ?? null,
                'reason' => 'limit_exceeded',
                'message' => "Plano free permite no máximo {$limit} relatórios.",
            ];
        }

        return $accepted;
    }

    /**
     * Overwrite tenant/ownership fields with server-side values so a
     * malicious or stale client payload cannot write on behalf of
     * another tenant.
     */
    protected function normalizeOwnership(array $item, Tenant $tenant, string $ownerTenantId): array
    {
        $item['tenant_id'] = $tenant->id;
        $item['created_by_tenant_id'] = $tenant->id;
        $item['owner_tenant_id'] = $ownerTenantId;

        return $item;
    }

    protected function resolveModels(?string $table = null): string|array
    {
        $all = array_filter(config('sync.models'), function($table) {
            return in_array($table, config('sync.push'));
        }, ARRAY_FILTER_USE_KEY);

        return ! empty($all[$table]) ? $all[$table] : $all;
    }

    protected function createSynchronization(string $syncedAt): Synchronization
    {
        /** @var Tenant $tenant */
        $tenant = auth()->user();
        return $tenant->synchronizations()->create([
            'type' => 'push',
            'created_at' => $syncedAt,
            'updated_at' => $syncedAt,
        ]);
    }
}
