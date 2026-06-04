<?php

namespace Modules\Support\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Shared\Exceptions\ForbiddenException;
use Modules\Shared\Exceptions\NotFoundException;
use Modules\Support\Events\TicketReplied;
use Modules\Support\Http\Resources\ReplyResource;
use Modules\Support\Ticket;
use Modules\Support\Reply;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class TicketReplyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Ticket $ticket)
    {
        $replies = QueryBuilder::for($ticket->replies())
            ->allowedSorts(['created_at'])
            ->defaultSort('created_at')
            ->allowedIncludes(['ticket', 'user'])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query());

        return ReplyResource::collection($replies)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Ticket $ticket)
    {
        throw_if(!auth()->check(), ForbiddenException::class, 'This action is unauthorized.');

        $validated = $request->validate(['message' => 'required|string']);
        $reply = $ticket->replies()->create([...$validated, 'user_id' => auth()->user()->id]);

        event(new TicketReplied($reply));

        return ReplyResource::make($reply)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $reply = QueryBuilder::for(Reply::class)
            ->allowedIncludes(['ticket', 'user'])
            ->findOr($id, fn() => throw new NotFoundException('Reply not found'));

        return ReplyResource::make($reply)->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        throw_if(!auth()->check(), ForbiddenException::class, 'This action is unauthorized.');

        $reply = Reply::findOr($id, fn() => throw new NotFoundException('Reply not found!'));

        $validated = $request->validate(['message' => 'required|string']);
        $reply->update($validated);

        return ReplyResource::make($reply)->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        throw_if(!auth()->check(), ForbiddenException::class, 'This action is unauthorized.');

        $reply = Reply::findOr($id, fn() => throw new NotFoundException('Reply not found!'));
        $reply->delete();

        return response()->noContent();
    }
}
