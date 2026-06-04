<?php

namespace Modules\Sync\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Sync\Actions\Pull;
use Modules\Sync\Infrastructure\Http\Requests\PullRequest;

class PullController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(PullRequest $request, Pull $action)
    {
        try {
            return $action->fromRequest($request)->execute();
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
