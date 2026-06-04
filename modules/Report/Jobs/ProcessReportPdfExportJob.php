<?php

namespace Modules\Report\Jobs;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Modules\Report\Enums\ExportTypeEnum;
use Modules\Report\Enums\ReportExportStatusEnum;
use Modules\Report\Report;

/**
 * Um único job por chunk: cria os exports (registro + path) e gera os PDFs no mesmo processo.
 * Path: reports/field_harvest/{synced_at_UTC}/{report_id}.pdf
 */
class ProcessReportPdfExportJob implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue, SerializesModels;

    /**
     * @var array<int, string>
     */
    public array $reportIds = [];

    public function __construct(array $reportIds = [])
    {
        $this->reportIds = array_values(array_map('strval', $reportIds));
    }

    public function handle(): void
    {
        $reportIds = $this->reportIds;
        logger()->info('ProcessReportPdfExportJob started', ['report_ids' => $reportIds, 'disk' => config('filesystems.default')]);

        $reports = Report::query()
            ->with(['lines', 'exports', 'farm.media', 'category'])
            ->whereNotNull('synced_at')
            ->whereIn('_id', $reportIds)
            ->whereHas('lines')
            ->get();

        if ($reports->isEmpty()) {
            logger()->warning('ProcessReportPdfExportJob: no reports found', ['report_ids' => $reportIds]);
            return;
        }

        $type = ExportTypeEnum::FIELD_HARVEST->value;
        $disk = config('filesystems.default');

        foreach ($reports as $report) {
            $export = $report->exports->firstWhere('type', ExportTypeEnum::FIELD_HARVEST);

            if (!$export) {
                $segment = Report::syncedAtToPathSegment($report->synced_at);
                if ($segment === null) {
                    logger()->warning('ProcessReportPdfExportJob: syncedAtToPathSegment returned null', ['report_id' => $report->id, 'synced_at' => $report->synced_at]);
                    continue;
                }
                $path = implode('/', [
                    'reports',
                    $type,
                    $segment,
                    "{$report->id}.pdf",
                ]);
                $export = $report->exports()->create(compact('type', 'path'));
            }

            $path = $export->path;
            if (empty($path)) {
                logger()->warning('ProcessReportPdfExportJob: empty path', ['report_id' => $report->id]);
                continue;
            }

            try {
                $pdf = Pdf::loadView('report::pdf.reports', ['report' => $report])
                    ->setPaper('a4', 'landscape')
                    ->setOption([
                    'fontDir' => public_path('fonts'),
                    'fontCache' => storage_path('fonts/cache'),
                    'defaultFont' => 'Inter',
                ]);

                Storage::disk($disk)->put($path, $pdf->output());
                $export->createStatus(ReportExportStatusEnum::GENERATED);
                logger()->info('Report PDF written', ['path' => $path, 'disk' => $disk]);
            }
            catch (\Throwable $e) {
                $export->createStatus(ReportExportStatusEnum::FAILED);
                logger()->error('ProcessReportPdfExportJob failed to generate PDF', [
                    'path' => $path,
                    'report_id' => $report->id,
                    'error' => $e->getMessage(),
                ]);
                report($e);
            }
        }
    }
}