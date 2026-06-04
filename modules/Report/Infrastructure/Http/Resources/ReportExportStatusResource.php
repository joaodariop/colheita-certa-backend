<?php

namespace Modules\Report\Infrastructure\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportExportStatusResource extends JsonResource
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
            'report_export_id' => $this->report_export_id,
            'report_export' => $this->whenLoaded(
                'reportExport',
                fn() => ReportExportResource::make($this->report_export),
            ),
            'status' => $this->status,
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
