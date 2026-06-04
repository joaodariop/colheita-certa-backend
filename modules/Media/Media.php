<?php

namespace Modules\Media;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use MongoDB\Laravel\Eloquent\HybridRelations;

class Media extends Model
{
    use HasUuids, SoftDeletes, HybridRelations;

    protected $connection = 'mysql';

    protected $guarded = [];

    protected $appends = [
        'url',
    ];

    public function relations(): HasMany
    {
        return $this->hasMany(MediaRelation::class);
    }

    public function attachTo(string $relatedTable, string|int $relatedId): MediaRelation
    {
        return $this->relations()->create(['related_table' => $relatedTable, 'related_id' => $relatedId]);
    }

    public function scopeRelatedTable(Builder $query, string $relatedTable): Builder
    {
        return $query->whereHas(
            'relations',
            fn(Builder $query): Builder => $query->where('related_table', $relatedTable)
        );
    }

    public function scopeRelatedId(Builder $query, string $relatedId): Builder
    {
        return $query->whereHas(
            'relations',
            fn(Builder $query): Builder => $query->where('related_id', $relatedId)
        );
    }

    public function size(): Attribute
    {
        return Attribute::get(fn(): string => format_bytes($this->attributes['size']));
    }

    public function url(): Attribute
    {
        return Attribute::get(function(): ?string {
            // External URL takes precedence (DemoSeeder, future CDN refs).
            $original = $this->attributes['original_url'] ?? null;
            if (! empty($original)) {
                return $original;
            }

            $disk = $this->attributes['disk'] ?? null;
            $path = $this->attributes['path'] ?? null;

            if (! $disk || ! $path) {
                return null;
            }

            $storage = \Storage::disk($disk);
            $visibility = $this->attributes['visibility'] ?? config('media.uploads.visibility');

            return $visibility === 'public'
                ? $storage->url($path)
                : $storage->temporaryUrl($path, now()->addMinutes(config('media.uploads.expires_at')));
        });
    }

    public function urlExpiresAt(): Attribute
    {
        return Attribute::get(function(): ?\DateTimeInterface {
            if (($this->attributes['visibility'] ?? config('media.uploads.visibility')) === 'private') {
                return now()->addMinutes(config('media.uploads.expires_at'));
            }

            return null;
        });
    }
}
