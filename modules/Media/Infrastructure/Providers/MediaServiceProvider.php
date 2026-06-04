<?php

namespace Modules\Media\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Shared\Traits\HasCommandLoader;

class MediaServiceProvider extends ServiceProvider
{
    use HasCommandLoader;

    public function boot(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2) . '/config.php', 'media');
        $this->loadMigrationsFrom(dirname(__DIR__) . '/Database/Migrations');

        $this->app->register(RouteServiceProvider::class);
        $this->app->register(EventServiceProvider::class);
    }
}
