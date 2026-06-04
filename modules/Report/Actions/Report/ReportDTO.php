<?php

namespace Modules\Report\Actions\Report;

use Modules\Shared\Contracts\DataTransferObject;

class ReportDTO implements DataTransferObject
{
    public function __construct(
        public ?string             $farmId,
        public ?string             $categoryId,
        public ?\DateTimeInterface $plantingDate,
        public ?\DateTimeInterface $harvestDate,
        public ?string             $fertilization,
        public ?string             $kind = 'field_harvest',
    )
    {
    }

    public static function fromArray(array $data): static
    {
        return new static(
            farmId: $data['farm_id'] ?? null,
            categoryId: $data['category_id'] ?? null,
            plantingDate: !empty($data['planting_date']) ? new \DateTime($data['planting_date']) : null,
            harvestDate: !empty($data['harvest_date']) ? new \DateTime($data['harvest_date']) : null,
            fertilization: $data['fertilization'] ?? null,
            kind: $data['kind'] ?? 'field_harvest',
        );
    }
}
