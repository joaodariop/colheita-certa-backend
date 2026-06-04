<?php

namespace Modules\Sync\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Endpoint de status do módulo Sync (útil para o app verificar disponibilidade da API).
 */
class SyncStatusController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'sync' => 'available',
        ]);
    }
}
