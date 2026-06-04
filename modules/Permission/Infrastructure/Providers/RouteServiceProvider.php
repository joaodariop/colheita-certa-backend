<?php

namespace Modules\Permission\Infrastructure\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as BaseRouteServiceProvider;

class RouteServiceProvider extends BaseRouteServiceProvider
{
    public function boot(): void
    {
        $this->routes(function () {
            \Route::middleware('api')
                ->prefix('api')
                ->group(dirname(__DIR__, 1) . '/Routes/api.php');
        });
    }
}
