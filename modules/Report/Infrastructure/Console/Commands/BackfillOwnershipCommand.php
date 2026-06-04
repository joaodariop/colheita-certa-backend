<?php

namespace Modules\Report\Infrastructure\Console\Commands;

use Illuminate\Console\Command;
use Modules\Report\Farm;
use Modules\Report\FarmTenant;
use Modules\Report\Report;
use Modules\Tenant\Tenant;

/**
 * Populate owner_tenant_id and created_by_tenant_id in legacy MongoDB
 * documents.
 *
 * Rules:
 *   - Report: owner_tenant_id = parent_tenant_id of the tenant_id if
 *     the tenant is a member, otherwise tenant_id itself.
 *     created_by_tenant_id = tenant_id.
 *   - Farm: owner_tenant_id derived from the FarmTenant pivot — pick
 *     the first tenant linked. created_by_tenant_id = same.
 *
 * Idempotent: documents that already have owner_tenant_id set are
 * skipped. Supports --dry-run for safe inspection.
 */
class BackfillOwnershipCommand extends Command
{
    protected $signature = 'tenants:backfill-ownership
                            {--dry-run : Only report counts, do not write}
                            {--chunk=500 : Chunk size for batching}';

    protected $description = 'Populate owner_tenant_id and created_by_tenant_id on legacy farms and reports';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $chunkSize = (int) $this->option('chunk');

        $this->info($dryRun ? 'DRY RUN — no writes.' : 'Live mode — writing to MongoDB.');

        $reportsUpdated = $this->backfillReports($dryRun, $chunkSize);
        $farmsUpdated = $this->backfillFarms($dryRun, $chunkSize);

        $this->newLine();
        $this->info("Reports updated: {$reportsUpdated}");
        $this->info("Farms updated:   {$farmsUpdated}");

        return Command::SUCCESS;
    }

    protected function backfillReports(bool $dryRun, int $chunkSize): int
    {
        $this->line('Backfilling reports...');
        $count = 0;

        Report::whereNull('owner_tenant_id')
            ->orderBy('_id')
            ->chunk($chunkSize, function ($reports) use (&$count, $dryRun) {
                foreach ($reports as $report) {
                    $tenantId = $report->tenant_id;
                    if ($tenantId === null) {
                        continue;
                    }

                    $ownerTenantId = $this->resolveOwnerTenantId($tenantId);

                    if (! $dryRun) {
                        $report->owner_tenant_id = $ownerTenantId;
                        $report->created_by_tenant_id = $report->created_by_tenant_id ?? $tenantId;
                        $report->save();
                    }

                    $count++;
                }
            });

        return $count;
    }

    protected function backfillFarms(bool $dryRun, int $chunkSize): int
    {
        $this->line('Backfilling farms...');
        $count = 0;

        Farm::whereNull('owner_tenant_id')
            ->orderBy('_id')
            ->chunk($chunkSize, function ($farms) use (&$count, $dryRun) {
                foreach ($farms as $farm) {
                    // Farms link to tenants via a pivot (FarmTenant). Pick
                    // the earliest linked tenant as the historical creator;
                    // if missing, leave the doc untouched.
                    $firstPivot = FarmTenant::where('farm_id', $farm->_id)
                        ->orderBy('created_at')
                        ->first();

                    if ($firstPivot === null || $firstPivot->tenant_id === null) {
                        continue;
                    }

                    $tenantId = $firstPivot->tenant_id;
                    $ownerTenantId = $this->resolveOwnerTenantId($tenantId);

                    if (! $dryRun) {
                        $farm->owner_tenant_id = $ownerTenantId;
                        $farm->created_by_tenant_id = $farm->created_by_tenant_id ?? $tenantId;
                        $farm->save();
                    }

                    $count++;
                }
            });

        return $count;
    }

    protected function resolveOwnerTenantId(string $tenantId): string
    {
        $tenant = Tenant::find($tenantId);
        if ($tenant === null) {
            return $tenantId;
        }

        return $tenant->ownerTenantId();
    }
}
