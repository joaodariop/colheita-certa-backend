<?php

namespace Modules\Report\Infrastructure\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Media\Infrastructure\Http\Resources\MediaResource;

class ReportLineResource extends JsonResource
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
            'report_id' => $this->report_id,
            'report' => $this->whenLoaded(
                'report',
                fn() => ReportResource::make($this->report),
            ),
            'materials_names' => $this->materials_names,
            'materials' => $this->whenLoaded(
                'materials',
                fn() => MaterialResource::collection($this->materials),
            ),
            'width' => $this->width,
            'height' => $this->height,
            'area' => $this->area,
            'area_unit' => $this->area_unit,
            'weight' => $this->weight,
            'humidity' => $this->humidity,
            'media' => $this->whenLoaded(
                'media',
                fn() => MediaResource::collection($this->media),
            ),
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
