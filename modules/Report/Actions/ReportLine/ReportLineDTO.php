<?php

namespace Modules\Report\Actions\ReportLine;

use Modules\Report\Enums\AreaUnitEnum;
use Modules\Shared\Contracts\DataTransferObject;

class ReportLineDTO implements DataTransferObject
{
    public function __construct(
        public ?float        $width,
        public ?float        $height,
        public ?float        $area,
        public ?AreaUnitEnum $areaUnit,
        public ?float        $weight,
        public ?float        $humidity,
        public ?array        $materialIds,
    )
    {
    }

    public static function fromArray(array $data): static
    {
        return new static(
            width: $data['width'] ?? null,
            height: $data['height'] ?? null,
            area: $data['area'] ?? null,
            areaUnit: !empty($data['area_unit']) ? AreaUnitEnum::tryFrom($data['area_unit']) : null,
            weight: $data['weight'] ?? null,
            humidity: $data['humidity'] ?? null,
            materialIds: $data['material_ids'] ?? null,
        );
    }
}
