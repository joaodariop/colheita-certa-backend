<?php

namespace Modules\Support\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReplyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'user_id' => $this->user_id,
            'message' => $this->message,

            'ticket' => $this->whenLoaded(
                'ticket',
                fn() => new TicketResource($this->ticket),
            ),
            'user' => $this->whenLoaded(
                'user',
                fn() => $this->user->only('id', 'name', 'username', 'bio'),
            ),

            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
