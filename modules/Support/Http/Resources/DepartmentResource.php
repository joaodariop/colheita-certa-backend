<?php

namespace Modules\Support\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DepartmentResource extends JsonResource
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
            'name' => $this->name,
            'description' => $this->description,
            'tickets_count' => $this->tickets_count,
            'tickets' => $this->whenLoaded(
                'tickets',
                fn() => TicketResource::collection($this->tickets),
            ),
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
