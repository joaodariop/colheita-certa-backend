<?php

namespace Modules\Report\Actions\Report;

use Modules\Shared\Contracts\{CreateActionInterface, DataTransferObject};
use Modules\Report\Report;

class CreateReport implements CreateActionInterface
{
    /**
     * @param ReportDTO $dto
     * @return Report
     */
    public function execute(DataTransferObject $dto): Report
    {
        return auth()->user()->reports()->create([
            'kind' => $dto->kind,
            'farm_id' => $dto->farmId,
            'category_id' => $dto->categoryId,
            'planting_date' => $dto->plantingDate,
            'harvest_date' => $dto->harvestDate,
            'fertilization' => $dto->fertilization,
        ]);
    }
}
