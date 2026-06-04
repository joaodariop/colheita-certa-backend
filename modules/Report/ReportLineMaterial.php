<?php

namespace Modules\Report;

use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Report\Traits\SynchronizableTrait;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;
use MongoDB\Laravel\Relations\BelongsTo;

class ReportLineMaterial extends Model
{
    use HasFactory, HasUuids, SoftDeletes, SynchronizableTrait;

    protected $connection = 'mongodb';
    protected string $collection = 'report_line_materials';
    protected $primaryKey = '_id';

    protected $guarded = [];

    public function reportLine(): BelongsTo
    {
        return $this->belongsTo(ReportLine::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
