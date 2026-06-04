<?php

namespace Modules\Sync\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;
class SyncServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__,2) . '/config.php', 'sync');
        $this->loadMigrationsFrom(dirname(__DIR__) . '/Database/Migrations');

        $this->app->register(RouteServiceProvider::class);
        $this->app->register(EventServiceProvider::class);
    }
}
