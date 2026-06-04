<?php

namespace Modules\Report\Infrastructure\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as BaseEventServiceProvider;
use Modules\Report\Listeners\{GeneratePdfWorkflow};
use Modules\Report\ReportExport;
use Modules\Report\Observers\{ReportExportObserver};

class EventServiceProvider extends BaseEventServiceProvider
{
    protected $listen = [
        'synchronization.pushed' => [
            GeneratePdfWorkflow::class,
        ],
    ];

    public function boot(): void
    {
        parent::boot();

        ReportExport::observe(ReportExportObserver::class);
    }
}
