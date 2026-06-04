<?php

namespace Modules\Support\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Support\Actions\Ticket\ListTicket;
use Modules\Support\Http\Requests\AssociateTagOnTicketRequest;
use Modules\Support\Http\Resources\TicketResource;
use Modules\Support\Tag;
use Modules\Support\Ticket;

class TagTicketController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Tag $tag, ListTicket $list)
    {
        $tickets = $list->execute($tag->tickets());

        return TicketResource::collection($tickets)->response();
    }

    public function store(AssociateTagOnTicketRequest $request, Ticket $ticket)
    {
        try {
            $ticket->tags()->attach($request->validated('tag_id'));

            return response()->json([
                'message' => 'Tag attached successfully',
            ], 201);
        } catch (\Throwable $exception) {
            logger()->error('Failed to attach tag to ticket', [
                'ticket_id' => $ticket->id,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Failed to attach tag',
            ], 400);
        }
    }
}
