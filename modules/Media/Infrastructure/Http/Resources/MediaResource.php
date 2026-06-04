<?php

namespace Modules\Media\Infrastructure\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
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
            'file_name' => $this->file_name,
            'mime_type' => $this->mime_type,
            'path' => $this->path,
            'url' => $this->url,
            'url_expires_at' => $this->when(
                ! empty($this->url_expires_at),
                fn() => $this->url_expires_at?->toISOString()
            ),
            'disk' => $this->disk,
            'visibility' => $this->visibility,
            'file_hash' => $this->file_hash,
            'collection' => $this->collection,
            'size' => $this->size,
            'relations' => $this->whenLoaded('relations', function($relations) {
                return $relations->map(fn($relation) => [
                    'related_table' => $relation->related_table,
                    'related_id' => $relation->related_id,
                ]);
            }),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
