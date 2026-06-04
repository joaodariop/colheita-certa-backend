<?php

namespace Modules\Report\Infrastructure\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            '_id' => $this->id,
            'name' => $this->name,
            'materials' => $this->whenLoaded(
                'materials',
                fn() => MaterialResource::collection($this->materials),
            ),
            'reports' => $this->whenLoaded(
                'reports',
                fn() => ReportResource::collection($this->reports),
            ),
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
