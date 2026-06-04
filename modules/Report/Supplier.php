<?php

namespace Modules\Report;

use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Report\Traits\SynchronizableTrait;
use MongoDB\Laravel\Eloquent\Builder;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;
use Modules\Report\Infrastructure\Database\Factories\SupplierFactory;
use MongoDB\Laravel\Relations\HasMany;

class Supplier extends Model
{
    use HasFactory, HasUuids, SoftDeletes, SynchronizableTrait;

    protected $connection = 'mongodb';
    protected $collection = 'suppliers';
    protected $primaryKey = '_id';

    protected $guarded = [];

    protected static function newFactory(): SupplierFactory
    {
        return SupplierFactory::new();
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where('name', 'like', "%$search%");
    }
}
