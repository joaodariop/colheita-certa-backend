<?php

namespace Modules\Support\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\QueryBuilder;
use Modules\Support\Actions\Ticket\{CreateTicket, ListTicket, UpdateTicket};
use Modules\Support\Http\Requests\TicketRequest;
use Modules\Support\Http\Resources\TicketResource;
use Modules\Shared\Exceptions\{ForbiddenException, NotFoundException};
use Modules\Support\Ticket;
use Symfony\Component\HttpFoundation\Response;

class TicketController extends Controller
{
    protected string $model = Ticket::class;

    /**
     * Display a listing of the resource.
     */
    public function index(ListTicket $list)
    {
        $tickets = $list->execute($this->model);

        return TicketResource::collection($tickets)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TicketRequest $request, CreateTicket $create)
    {
        $ticket = $create->execute($request->toDTO());

        return TicketResource::make($ticket)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $ticket = QueryBuilder::for($this->model)
            ->allowedIncludes([
                'user',
                'department',
                'replies',
                'replies.user',
                'statuses',
                'status',
                'tags',
            ])
            ->findOr($id, fn() => throw new NotFoundException('Ticket not found'));

        return TicketResource::make($ticket)->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TicketRequest $request, string $id, UpdateTicket $update)
    {
        $ticket = Ticket::findOr($id, fn() => throw new NotFoundException('Ticket not found'));
        $ticket = $update->execute($ticket, $request->toDTO());

        return TicketResource::make($ticket)->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        throw_if(!auth()->check(), ForbiddenException::class, 'This action is unauthorized.');

        $ticket = QueryBuilder::for($this->model)->findOr($id, fn() => throw new NotFoundException('Ticket not found'));
        $ticket->delete();

        return response()->noContent();
    }
}
