<?php

namespace Modules\Report\Infrastructure\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportExportResource extends JsonResource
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
            'type' => $this->type,
            // 'path' => $this->path,
            'url' => $this->url,
            'status' => $this->whenLoaded(
                'status',
                fn() => ReportExportStatusResource::make($this->status),
            ),
            'statuses' => $this->whenLoaded(
                'statuses',
                fn() => ReportExportStatusResource::collection($this->statuses),
            ),
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
