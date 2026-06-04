<?php

namespace Modules\Report;

use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Report\Enums\ExportTypeEnum;
use Modules\Report\Traits\SynchronizableTrait;
use Modules\Shared\Traits\HasMedia;
use MongoDB\BSON\Regex;
use MongoDB\Laravel\Eloquent\HybridRelations;
use MongoDB\Laravel\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Modules\Report\Infrastructure\Database\Factories\ReportFactory;
use Modules\Tenant\Scopes\TenantScope;
use Modules\Tenant\Tenant;
use MongoDB\Laravel\Relations\BelongsTo as MongoDBBelongsTo;
use MongoDB\Laravel\Relations\HasMany;

//#[ScopedBy([TenantScope::class])]
class Report extends Model
{
    use HasFactory, HasUuids, SoftDeletes, SynchronizableTrait, HasMedia;

    protected $connection = 'mongodb';
    protected string $collection = 'reports';
    protected $primaryKey = '_id';

    protected $guarded = [];

    protected $casts = [
        'planting_date' => 'date:Y-m-d',
        'harvest_date' => 'date:Y-m-d',
    ];

    protected $appends = [
        'export_path',
        // Sprint 2/3 (E2.2 + E4.1) — exposto no /sync/pull e payloads admin:
        // - pdf_url: link autenticado do PDF do relatório (alias semântico
        //   de export_path; mantém export_path por compat)
        // - images_urls: array de URLs de fotos vinculadas ao relatório
        //   (mobile baixa em background pra cache local — E2.3)
        'pdf_url',
        'images_urls',
    ];

    protected static function newFactory(): ReportFactory
    {
        return ReportFactory::new();
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function farm(): MongoDBBelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function category(): MongoDBBelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ReportLine::class);
    }

    public function exports(): HasMany
    {
        return $this->hasMany(ReportExport::class);
    }

    public function scopeSearchTerm($query, $term)
    {
        $term = new Regex($term, 'i');

        return $query->where(function ($query) use ($term) {
            $query->orWhere('report_farms.name', 'regexp', $term)
                ->orWhere('report_categories.name', 'regexp', $term)
                ->orWhere('fertilization', 'regexp', $term);
        });
    }

    public function scopeByMaterials($query, $materials)
    {
        $materials = explode(',', $materials);

        return $query->whereHas('lines.materials', function ($query) use ($materials) {
            $query->whereIn('id', $materials);
        });
    }

    /**
     * Filter reports by the tenant that effectively owns them
     * (multi-tier access layer).
     *
     * Reports are written with owner_tenant_id pointing to the corporate
     * owner when the creator is a member, or to the creator itself
     * otherwise. Legacy fallback matches on tenant_id for documents
     * predating the backfill.
     */
    public function scopeOwnedBy($query, string $tenantId)
    {
        return $query->where(function ($q) use ($tenantId) {
            $q->where('owner_tenant_id', $tenantId)
                ->orWhere(function ($legacy) use ($tenantId) {
                    $legacy->whereNull('owner_tenant_id')
                        ->where('tenant_id', $tenantId);
                });
        });
    }

    /**
     * Filter reports by the tenant that personally collected them.
     *
     * Used by members, who should only see what they themselves
     * synced, not the entire umbrella of the corporate owner.
     */
    public function scopeCollectedBy($query, string $tenantId)
    {
        return $query->where(function ($q) use ($tenantId) {
            $q->where('created_by_tenant_id', $tenantId)
                ->orWhere(function ($legacy) use ($tenantId) {
                    $legacy->whereNull('created_by_tenant_id')
                        ->where('tenant_id', $tenantId);
                });
        });
    }

    /**
     * Único lugar que define o segmento de path a partir de synced_at.
     * Sempre UTC para o path do PDF ficar determinístico (Push grava synced_at em UTC).
     * Para exibição ao usuário use app timezone (America/Sao_Paulo).
     */
    public static function syncedAtToPathSegment(Carbon|string|null $syncedAt): ?string
    {
        if ($syncedAt === null || $syncedAt === '') {
            return null;
        }
        $carbon = $syncedAt instanceof Carbon ? $syncedAt->copy() : Carbon::parse($syncedAt);

        return $carbon->utc()->format('Y-m-d_H-i-s');
    }

    public function exportPath(): Attribute
    {
        return Attribute::get(function () {
            if (empty($this->attributes['synced_at'])) {
                return null;
            }

            // Se o relatório não tiver linhas, não deve ter PDF.
            if (!$this->lines()->exists()) {
                return null;
            }

            $segment = static::syncedAtToPathSegment($this->attributes['synced_at']);
            if ($segment === null) {
                return null;
            }
            // Sempre field_harvest: ProcessReportPdfExportJob usa esse tipo no path
            $path = implode('/', [
                'reports',
                ExportTypeEnum::FIELD_HARVEST->value,
                $segment,
                "{$this->id}.pdf",
            ]);

            return route('report.export.download', ['path' => $path, 'token' => '']);
        });
    }

    /**
     * Sprint 3 (E4.1) — alias semântico de export_path para o mobile.
     * Mantemos export_path no payload por compat com clientes antigos
     * (build-may-07 e anteriores), mas pdf_url é o nome canônico daqui
     * pra frente.
     */
    public function pdfUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->export_path);
    }

    /**
     * Sprint 2 (E2.2) — array de URLs das fotos do relatório, para o mobile
     * baixar em background pós-pull (E2.3 cache local).
     * Retorna [] quando relatório não tem fotos. URLs absolutas (não paths).
     */
    public function imagesUrls(): Attribute
    {
        return Attribute::get(function (): array {
            // App envia as fotos do relatório na collection 'galerias'
            // (ver mobile use-image-upload). Buscar 'photo' retornava [].
            return $this->media()
                ->where('collection', 'galerias')
                ->orderBy('created_at')
                ->get()
                ->pluck('url')
                ->filter()
                ->values()
                ->all();
        });
    }
}
