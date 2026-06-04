<?php

namespace Modules\Report\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Report\Enums\{ExportTypeEnum, ReportExportStatusEnum};
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Excel;
use Modules\Report\Exports\ReportLinesExport;
use Modules\Report\Report;

class GenerateXlsxExportJob implements ShouldQueue
{
    use Queueable, Dispatchable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Report $report,
    )
    {
        $this->report->load(['lines', 'exports']);
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if (! $this->report->synced_at || ! $this->report->lines()->exists()) {
            return;
        }

        $export = $this->report->exports()->ofType(ExportTypeEnum::TECHNICAL_VISIT)->first();

        if (empty($export) || empty($path = $export->path)) {
            return;
        }

        try {
            \Storage::put(
                $path,
                (new ReportLinesExport($this->report->lines))->raw(Excel::XLSX)
            );

            $export->createStatus(ReportExportStatusEnum::GENERATED);

        } catch (\Throwable $e) {
            $export->createStatus(ReportExportStatusEnum::FAILED);
            report($e);
        }
    }
}
