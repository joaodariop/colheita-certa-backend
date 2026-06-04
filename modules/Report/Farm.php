<?php

namespace Modules\Report;

use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Report\Traits\SynchronizableTrait;
use Modules\Shared\Traits\HasMedia;
use MongoDB\BSON\Regex;
use MongoDB\Laravel\Eloquent\Builder;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Modules\Report\Infrastructure\Database\Factories\FarmFactory;
use Modules\Tenant\Scopes\TenantScope;
use Modules\Tenant\Tenant;
use MongoDB\Laravel\Relations\HasMany;

//#[ScopedBy([TenantScope::class])]
class Farm extends Model
{
    use HasFactory, HasUuids, SoftDeletes, SynchronizableTrait, HasMedia;

    protected $connection = 'mongodb';
    protected $collection = 'farms';
    protected $primaryKey = '_id';

    protected $guarded = [];

    /**
     * Sprint 2 (E2.2) — expõe image_url no payload do /sync/pull para o
     * mobile poder baixar e cachear localmente sem precisar fazer N+1
     * requests separados a /api/media para cada fazenda.
     */
    protected $appends = ['image_url'];

    protected static function newFactory(): FarmFactory
    {
        return FarmFactory::new();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function farmTenants(): HasMany
    {
        return $this->hasMany(FarmTenant::class);
    }

    public function scopeSearchTerm(Builder $query, string $value): Builder
    {
        $term = new Regex($value, 'i');
        return $query->where(function ($query) use ($term) {
            $query->orWhere('name', 'regexp', $term)
                ->orWhere('description', 'regexp', $term)
                ->orWhere('owner', 'regexp', $term)
                ->orWhere('technician', 'regexp', $term)
                ->orWhere('city_name', 'regexp', $term)
                ->orWhere('state_uf', 'regexp', $term)
                ->orWhere('state_name', 'regexp', $term);
        });
    }

    /**
     * Filter farms by the tenant that effectively owns them
     * (multi-tier access layer).
     *
     * Farms are always written with owner_tenant_id pointing to the
     * corporate owner when the creator is a member, or to the creator
     * itself otherwise. A legacy fallback hits tenant_id for documents
     * predating the backfill.
     */
    public function scopeOwnedBy(Builder $query, string $tenantId): Builder
    {
        return $query->where(function ($q) use ($tenantId) {
            $q->where('owner_tenant_id', $tenantId)
                ->orWhere(function ($legacy) use ($tenantId) {
                    $legacy->whereNull('owner_tenant_id')
                        ->where('tenant_id', $tenantId);
                });
        });
    }

    public function photo(): Attribute
    {
        return Attribute::get(function () {
            // O app envia a foto do cadastro da fazenda na collection 'galerias'
            // (ver mobile farms-insert.ts). Buscar 'photo' deixava a foto órfã —
            // o PDF caía na imagem estática e o /sync/pull retornava image_url null.
            return $this->media()
                ->where('collection', 'galerias')
                ->latest('created_at')
                ->first();
        });
    }

    /**
     * Accessor consumido pelo /sync/pull e por payloads admin.
     * Retorna URL pública (ou pre-signed) da foto mais recente da farm,
     * ou null quando não há foto. Aceita N+1 acceitável para v1 — otimização
     * via eager-loading de media fica para PR posterior se virar gargalo.
     */
    public function imageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $photo = $this->photo;
            return $photo?->url ?? null;
        });
    }
}
