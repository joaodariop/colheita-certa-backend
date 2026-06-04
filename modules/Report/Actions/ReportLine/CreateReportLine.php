<?php

namespace Modules\Report\Actions\ReportLine;

use Modules\Shared\Contracts\DataTransferObject;
use Modules\Report\{Report, ReportLine};

class CreateReportLine
{
    /**
     * @param Report $report
     * @param ReportLineDTO $dto
     * @return ReportLine
     */
    public function execute(Report $report, DataTransferObject $dto): ReportLine
    {
        /** @var ReportLine $reportLine */
        $reportLine = $report->lines()->create([
            'width' => $dto->width,
            'height' => $dto->height,
            'area' => $dto->area,
            'area_unit' => $dto->areaUnit,
            'weight' => $dto->weight,
            'humidity' => $dto->humidity,
        ]);

        if ($dto->materialIds) {
            $reportLine->materials()->attach($dto->materialIds);
        }

        $reportLine->load('materials');

        return $reportLine;
    }
}
