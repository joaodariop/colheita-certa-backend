<?php

namespace Modules\Report;

use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Report\Traits\SynchronizableTrait;
use Modules\Shared\Traits\HasMedia;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Modules\Report\Enums\AreaUnitEnum;
use Modules\Report\Infrastructure\Database\Factories\ReportLineFactory;
use Modules\Tenant\Tenant;
use MongoDB\Laravel\Relations\BelongsTo;
use MongoDB\Laravel\Relations\BelongsToMany;
use MongoDB\Laravel\Relations\HasMany;

class ReportLine extends Model
{
    use HasFactory, HasUuids, SoftDeletes, SynchronizableTrait, HasMedia;

    protected $connection = 'mongodb';
    protected string $collection = 'report_lines';
    protected $primaryKey = '_id';

    protected $guarded = [];

    protected $casts = [
        'width' => 'float',
        'height' => 'float',
        'area' => 'float',
        // 'area_unit' => AreaUnitEnum::class,
        'weight' => 'float',
        'humidity' => 'float',
    ];

    protected static function newFactory(): ReportLineFactory
    {
        return ReportLineFactory::new();
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(Material::class, ReportLineMaterial::class);
    }

    public function areaUnit(): Attribute
    {
        return Attribute::make(
            get: function() {
                return AreaUnitEnum::tryFrom($this->attributes['area_unit'])?->value
                    ?? $this->report->tenant?->all_settings['area_unit']
                    ?? config('tenant.default_settings.area_unit');
            },
            set: function($value) {
                if ($value instanceof AreaUnitEnum) {
                    return $value;
                }
                return AreaUnitEnum::tryFrom($value)?->value
                    ?? $this->report->tenant?->all_settings['area_unit']
                    ?? config('tenant.default_settings.area_unit');
            },
        );
    }

    public function materialsNames(): Attribute
    {
        return Attribute::get(fn() => $this->materials->isNotEmpty()
            ? $this->materials->pluck('name')->join(' + ')
            : 'Sem materiais');
    }

    public function wetYield(): Attribute
    {
        return Attribute::get(fn() => $this->area > 0 ? $this->weight / $this->area / 60 : 0);
    }

    public function dryYield(): Attribute
    {
        return Attribute::get(fn() => $this->wet_yield > 0 ? (100 - $this->humidity) / 86 * $this->wet_yield : 0);
    }
}
