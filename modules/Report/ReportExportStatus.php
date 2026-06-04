<?php

namespace Modules\Report;

use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Modules\Report\Enums\ReportExportStatusEnum;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;
use MongoDB\Laravel\Relations\BelongsTo;

class ReportExportStatus extends Model
{
    use HasUuids, SoftDeletes;

    protected $connection = 'mongodb';
    protected string $collection = 'report_export_statuses';
    protected $primaryKey = '_id';

    protected $guarded = [];

    protected $casts = [
        'status' => ReportExportStatusEnum::class,
    ];

    public function reportExport(): BelongsTo
    {
        return $this->belongsTo(ReportExport::class);
    }
}
