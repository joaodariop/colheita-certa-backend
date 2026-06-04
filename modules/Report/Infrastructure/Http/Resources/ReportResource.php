<?php

namespace Modules\Report\Infrastructure\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Media\Infrastructure\Http\Resources\MediaResource;
use Modules\Tenant\Infrastructure\Http\Resources\TenantResource;

class ReportResource extends JsonResource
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
            'kind' => $this->kind ?? 'field_harvest',
            'tenant_id' => $this->tenant_id,
            'tenant' => $this->whenLoaded(
                'tenant',
                fn() => TenantResource::make($this->tenant),
            ),
            'farm_id' => $this->farm_id,
            'farm' => $this->whenLoaded(
                'farm',
                fn() => FarmResource::make($this->farm),
            ),
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded(
                'category',
                fn() => CategoryResource::make($this->category),
            ),
            'planting_date' => $this->planting_date?->format('Y-m-d'),
            'harvest_date' => $this->harvest_date?->format('Y-m-d'),
            'fertilization' => $this->fertilization,
            'export_path' => $this->export_path,
            'lines' => $this->whenLoaded(
                'lines',
                fn() => ReportLineResource::collection($this->lines),
            ),
            'exports' => $this->whenLoaded(
                'exports',
                fn() => ReportExportResource::collection($this->exports),
            ),
            'media' => $this->whenLoaded(
                'media',
                fn() => MediaResource::collection($this->media),
            ),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
