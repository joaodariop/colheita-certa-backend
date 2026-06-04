<?php

namespace Modules\Media;

use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaRelation extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'media_id',
        'related_table',
        'related_id',
    ];

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function getRelatedModel()
    {
        return app(config('media.relatable_models.' . $this->related_table))->find($this->related_id);
    }
}
