<?php

namespace Modules\Support\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Support\Enums\TicketPriorityEnum;

class TicketPriorityController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        $data = array_map(fn($type) => [
            'label' => TicketPriorityEnum::getLabel($type),
            'value' => $type,
            'friendly_value' => TicketPriorityEnum::from($type)->toString(),
        ], TicketPriorityEnum::values());

        return response()->json(compact('data'));
    }
}
