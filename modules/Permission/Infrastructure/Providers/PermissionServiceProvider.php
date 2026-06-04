<?php

namespace Modules\Permission\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Shared\Traits\HasCommandLoader;
use Modules\Shared\ValueObjects\Path;

class PermissionServiceProvider extends ServiceProvider
{
    use HasCommandLoader;

    public function boot(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2) . '/config.php', 'permission');
        $this->loadMigrationsFrom(dirname(__DIR__) . '/Database/Migrations');
        $this->loadCommandsFrom(new Path(dirname(__DIR__) . '/Console/Commands'));

        $this->app->register(RouteServiceProvider::class);
        $this->app->register(EventServiceProvider::class);
    }
}
