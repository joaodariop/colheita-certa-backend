<?php

namespace Modules\Report\Observers;

use Modules\Report\Enums\ReportExportStatusEnum;
use Modules\Report\ReportExport;

class ReportExportObserver
{
    public function created(ReportExport $reportExport): void
    {
        $reportExport->createStatus(ReportExportStatusEnum::PENDING);
    }
}
