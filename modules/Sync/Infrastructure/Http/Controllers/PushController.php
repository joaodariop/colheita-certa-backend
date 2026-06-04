<?php

namespace Modules\Sync\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Sync\Actions\Push;
use Modules\Sync\Exceptions\ContractSuspendedException;
use Modules\Sync\Infrastructure\Http\Requests\PushRequest;
use Modules\Sync\Infrastructure\Http\Resources\SynchronizationResource;

class PushController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(PushRequest $request, Push $action)
    {
        try {
            $result = $action->fromRequest($request)->executeWithReport();

            if ($result['synchronization'] === null) {
                throw new \Exception('Failed to synchronize data');
            }

            $payload = SynchronizationResource::make($result['synchronization'])
                ->response()
                ->getData(true);

            // Surface multi-tier guard outcomes alongside the canonical
            // Synchronization resource so the mobile app can react to
            // rejected items (e.g. show a paywall toast).
            $payload['accepted'] = $result['accepted'];
            $payload['rejected'] = $result['rejected'];

            return response()->json($payload);
        } catch (ContractSuspendedException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'reason' => 'contract_suspended',
            ], 403);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
