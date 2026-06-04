<?php

namespace Modules\Report\Infrastructure\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Media\Infrastructure\Http\Resources\MediaResource;

class FarmResource extends JsonResource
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
            'owner' => $this->owner,
            'technician' => $this->technician,

            // Geo snapshot (D2 — denormalized for read efficiency)
            'state_id' => $this->state_id,
            'city_id' => $this->city_id,
            'state_uf' => $this->state_uf,
            'state_name' => $this->state_name,
            'city_name' => $this->city_name,
            'city_ibge_code' => $this->city_ibge_code,

            'reports' => $this->whenLoaded(
                'reports',
                fn() => ReportResource::collection($this->reports),
            ),
            'farm_tenants' => $this->whenLoaded(
                'farmTenants',
                fn() => $this->farmTenants,
            ),
            'media' => $this->whenLoaded(
                'media',
                fn() => MediaResource::collection($this->media),
            ),
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
