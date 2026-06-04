<?php

namespace Modules\Report;

use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Report\Traits\SynchronizableTrait;
use MongoDB\BSON\Regex;
use MongoDB\Laravel\Eloquent\Builder;
use MongoDB\Laravel\Eloquent\DocumentModel;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Modules\Report\Infrastructure\Database\Factories\CategoryFactory;
use MongoDB\Laravel\Relations\HasMany;

class Category extends Model
{
    use HasFactory, HasUuids, SoftDeletes, DocumentModel, SynchronizableTrait;

    protected $connection = 'mongodb';
    protected $collection = 'categories';
    protected $primaryKey = '_id';

    protected $guarded = [];

    protected static function newFactory(): CategoryFactory
    {
        return CategoryFactory::new();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    public function scopeSearchTerm(Builder $query, string $search): Builder
    {
        $term = new Regex($search, 'i');

        return $query->where(function ($query) use ($term) {
            $query->orWhere('name', 'regexp', $term);
        });
    }
}
