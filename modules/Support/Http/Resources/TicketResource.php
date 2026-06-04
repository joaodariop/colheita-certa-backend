<?php

namespace Modules\Support\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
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
            'user_id' => $this->user_id,
            'department_id' => $this->department_id,
            'subject' => $this->subject,
            'message' => $this->message,
            'priority' => $this->priority->toString(),
            'replies_count' => $this->replies_count,

            'user' => $this->whenLoaded(
                'user',
                fn() => $this->user->only('id', 'name', 'username', 'bio'),
            ),
            'department' => $this->whenLoaded(
                'department',
                fn() => new DepartmentResource($this->department),
            ),
            'replies' => $this->whenLoaded(
                'replies',
                fn() => ReplyResource::collection($this->replies),
            ),
            'status' => $this->whenLoaded(
                'status',
                fn() => new TicketStatusResource($this->status),
            ),
            'statuses' => $this->whenLoaded(
                'statuses',
                fn() => TicketStatusResource::collection($this->statuses),
            ),
            'tags' => $this->whenLoaded(
                'tags',
                fn() => TagResource::collection($this->tags),
            ),

            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
