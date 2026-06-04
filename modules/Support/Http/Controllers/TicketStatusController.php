<?php

namespace Modules\Support\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Support\Enums\TicketStatusEnum;

class TicketStatusController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        $data = array_map(fn($type) => [
            'value' => $type,
            'label' => TicketStatusEnum::getLabel($type),
        ], TicketStatusEnum::values());

        return response()->json(compact('data'));
    }
}
