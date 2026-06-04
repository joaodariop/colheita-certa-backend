<?php

namespace Modules\Support\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Support\Actions\Ticket\ListTicket;
use Modules\Support\Department;
use Modules\Support\Http\Resources\TicketResource;

class DepartmentTicketController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Department $department, ListTicket $list)
    {
        $tickets = $list->execute($department->tickets());

        return TicketResource::collection($tickets)->response();
    }
}
