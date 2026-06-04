<?php

namespace Modules\Support;

use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsToMany};
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Support\Infrastructure\Database\Factories\TagFactory;

class Tag extends Model
{
    use HasFactory, HasUuids, SoftDeletes, Sluggable;

    protected $table = 'support_tags';

    protected $guarded = [];

    protected $withCount = ['tickets'];

    protected static function newFactory(): TagFactory
    {
        return TagFactory::new();
    }

    /**
     * Return the sluggable configuration array for this model.
     *
     * @return array
     */
    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'name',
            ],
        ];
    }

    public function tickets(): BelongsToMany
    {
        return $this->belongsToMany(Ticket::class, TicketTag::class);
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where('name', 'like', "%$search%");
    }

    public function scopeHasTickets(Builder $query): Builder
    {
        return $query->whereHas('tickets');
    }
}
