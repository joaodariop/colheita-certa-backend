<?php

namespace Modules\Report\Infrastructure\Http\Middlewares;

class DebugSyncMiddleware
{
    public function handle($request, $next)
    {
        $response = $next($request);

        logger()->info('DebugSyncMiddleware', [
            'request' => $request->all(),
            'response' => $response,
        ]);

        return $response;
    }

}
