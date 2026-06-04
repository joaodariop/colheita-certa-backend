<?php

namespace Modules\Sync\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Shared\Exceptions\NotFoundException;
use Modules\Sync\Infrastructure\Http\Resources\SynchronizationResource;
use Modules\Tenant\Tenant;

class SynchronizationController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        try {
            /** @var Tenant $tenant */
            $tenant = auth()->user();

            if (!$synchronization = $tenant->synchronizations()->latest()->first()) {
                throw new NotFoundException('No synchronization found');
            }

            return SynchronizationResource::make($synchronization)->response();
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
