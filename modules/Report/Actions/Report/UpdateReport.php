<?php

namespace Modules\Report\Actions\Report;

use Modules\Shared\Contracts\DataTransferObject;
use MongoDB\Laravel\Eloquent\Model;
use Modules\Report\Report;

class UpdateReport
{
    /**
     * @param Report $model
     * @param ReportDTO $dto
     * @return Report
     */
    public function execute(Model $model, DataTransferObject $dto): Report
    {
        $model->update(array_filter([
            'kind' => $dto->kind,
            'farm_id' => $dto->farmId,
            'category_id' => $dto->categoryId,
            'planting_date' => $dto->plantingDate,
            'harvest_date' => $dto->harvestDate,
            'fertilization' => $dto->fertilization,
        ]));

        return $model;
    }
}
