<?php

namespace Modules\Report;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Modules\Report\Enums\ExportTypeEnum;
use Modules\Report\Enums\ReportExportStatusEnum;
use MongoDB\Laravel\Eloquent\Builder;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;
use MongoDB\Laravel\Relations\{BelongsTo, HasMany, HasOne};

class ReportExport extends Model
{
    use HasUuids, SoftDeletes;

    protected $connection = 'mongodb';
    protected string $collection = 'report_exports';
    protected $primaryKey = '_id';

    protected $guarded = [];

    protected $appends = [
        'url',
    ];

    protected $casts = [
        'type' => ExportTypeEnum::class,
    ];

    protected $hidden = [
        'path',
    ];

    public function createStatus(ReportExportStatusEnum $status): ReportExportStatus
    {
        return $this->statuses()->create(compact('status'));
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function statuses(): HasMany
    {
        return $this->hasMany(ReportExportStatus::class);
    }

    public function status(): HasOne
    {
        return $this->hasOne(ReportExportStatus::class)->orderBy('created_at', 'desc');
    }

    public function scopeOfType(Builder $query, $type): void
    {
        $query->where('type', $type);
    }

    public function scopeStatus(Builder $query, string|ReportExportStatusEnum $value): Builder
    {
        $status = is_string($value) ? ReportExportStatusEnum::from($value) : $value;
        return $query->whereHas('status', fn($query) => $query->where('status', $status));
    }

    public function url(): Attribute
    {
        return Attribute::get(function(): ?string {
            $path = $this->attributes['path'] ?? null;
            return $path ? route('report.export.download', ['path' => $path, 'token' => '']) : null;
        });
    }
}
