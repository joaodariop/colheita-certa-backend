<?php

namespace Modules\Report\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Shared\Traits\HasCommandLoader;
use Modules\Shared\ValueObjects\Path;

class ReportServiceProvider extends ServiceProvider
{
    use HasCommandLoader;

    public function boot(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2) . '/config.php', 'report');
        $this->loadMigrationsFrom(dirname(__DIR__) . '/Database/Migrations');
        $this->loadCommandsFrom(new Path(dirname(__DIR__) . '/Console/Commands'));

        $this->loadViewsFrom(dirname(__DIR__, 2) . '/View', 'report');
        \Blade::componentNamespace('Modules\\Report\\View\\Components', 'report');


        $this->app->register(RouteServiceProvider::class);
        $this->app->register(EventServiceProvider::class);
    }
}
