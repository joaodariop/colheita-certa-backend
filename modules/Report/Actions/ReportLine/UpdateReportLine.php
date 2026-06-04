<?php

namespace Modules\Report\Actions\ReportLine;

use Modules\Shared\Contracts\DataTransferObject;
use MongoDB\Laravel\Eloquent\Model;
use Modules\Report\ReportLine;

class UpdateReportLine
{
    /**
     * @param ReportLine $model
     * @param ReportLineDTO $dto
     * @return ReportLine
     */
    public function execute(Model $model, DataTransferObject $dto): ReportLine
    {
        $model->update(array_filter([
            'width' => $dto->width,
            'height' => $dto->height,
            'area' => $dto->area,
            'area_unit' => $dto->areaUnit,
            'weight' => $dto->weight,
            'humidity' => $dto->humidity,
        ]));

        if ($dto->materialIds) {
            $model->materials()->sync($dto->materialIds);
        }

        $model->refresh();
        $model->load('materials');

        return $model;
    }
}
