<?php

namespace Modules\Report\Listeners;

use Modules\Report\Jobs\ProcessReportPdfExportJob;

class GeneratePdfWorkflow
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle($event): void
    {
        $reportIds = is_array($event) && isset($event['reportIdsToProcess'])
            ? $event['reportIdsToProcess']
            : (is_array($event) ? $event : []);

        $reportIds = array_values(array_map('strval', (array)$reportIds));
        if (empty($reportIds)) {
            return;
        }

        \ChunkProcessor::from($reportIds)
            ->chunkSize(25)
            ->delayInterval(15)
            ->useChunks()
            ->processWith(function (array $chunkedIds, int $seconds) {
                dispatch(
                    (new ProcessReportPdfExportJob($chunkedIds))->delay(now()->addSeconds($seconds))
                );
            })
            ->process();
    }
}
