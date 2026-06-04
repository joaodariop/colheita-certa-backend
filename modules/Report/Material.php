<?php

namespace Modules\Report;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Report\Traits\SynchronizableTrait;
use MongoDB\Laravel\Eloquent\Builder;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;
use Modules\Report\Infrastructure\Database\Factories\MaterialFactory;
use MongoDB\Laravel\Relations\BelongsTo;

class Material extends Model
{
    use HasFactory, HasUuids, SoftDeletes, SynchronizableTrait;

    protected $connection = 'mongodb';
    protected $collection = 'materials';
    protected $primaryKey = '_id';

    protected $guarded = [];

    protected $casts = [
        'sack_weight' => 'float',
    ];

    protected static function newFactory(): MaterialFactory
    {
        return MaterialFactory::new();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Nome normalizado do material para deduplicar variantes em agregações
     * de Intelligence (lower + trim + collapse de whitespace).
     *
     * Ex: "Pioneer P3565 ", " pioneer p3565", "Pioneer  P3565" → "pioneer p3565"
     *
     * Pipeline Mongo replica essa lógica via $toLower + $trim + $regexReplace
     * para que server-side e PHP-side concordem no agrupamento.
     *
     * Memória: feedback intelligence gap 2 (cultivar não é FK, normalização vira accessor).
     */
    public function normalizedName(): Attribute
    {
        return Attribute::get(function (): string {
            $name = (string) ($this->attributes['name'] ?? '');
            return preg_replace('/\s+/', ' ', strtolower(trim($name))) ?? '';
        });
    }

    public function scopeSearchTerm(Builder $query, string $search): Builder
    {
        $term = new \MongoDB\BSON\Regex($search, 'i');

        return $query
            ->where(function ($query) use ($term) {
                $query->orWhere('name', 'regexp', $term)
                    ->orWhere('common_name', 'regexp', $term)
                    ->orWhere('description', 'regexp', $term)
                    ->orWhere('category.name', 'regexp', $term)
                    ->orWhere('supplier.name', 'regexp', $term);
            });
    }
}
