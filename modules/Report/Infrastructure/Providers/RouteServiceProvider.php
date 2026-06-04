<?php

namespace Modules\Report\Infrastructure\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as BaseRouteServiceProvider;

class RouteServiceProvider extends BaseRouteServiceProvider
{
    public function boot(): void
    {
        $this->routes(function() {
            \Route::middleware('api')
                ->prefix('api')
                ->as('report.')
                ->group(dirname(__DIR__, 1) . '/Routes/api.php');

            \Route::middleware('web')
                ->group(dirname(__DIR__, 1) . '/Routes/web.php');
        });
    }
}
