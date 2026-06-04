<?php

namespace Modules\Sync;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Sync\Enums\SyncTypeEnum;
use Modules\Tenant\Tenant;

class Synchronization extends Model
{
    use HasUuids, SoftDeletes;

    protected $guarded = [];

    protected $hidden = [
        'tenant_id',
    ];

    protected $casts = [
        'type' => SyncTypeEnum::class,
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function scopeOfType(Builder $query, $type): void
    {
        $query->where('type', $type);
    }
}
