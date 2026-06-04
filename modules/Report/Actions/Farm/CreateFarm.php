<?php

namespace Modules\Report\Actions\Farm;

use Modules\Geo\City;
use Modules\Report\Farm;
use Modules\Shared\Contracts\{CreateActionInterface, DataTransferObject};

class CreateFarm implements CreateActionInterface
{
    /**
     * @param FarmDTO $dto
     * @return Farm
     */
    public function execute(DataTransferObject $dto): Farm
    {
        $payload = [
            'name' => $dto->name,
            'owner' => $dto->owner,
            'technician' => $dto->technician,
        ];

        if ($dto->cityId !== null) {
            $payload = array_merge($payload, $this->resolveGeoSnapshot($dto->cityId));
        }

        $farm = Farm::create($payload);

        $farm->farmTenants()->create([
            'farm_id' => $farm->id,
            'tenant_id' => $dto->tenantId,
        ]);

        return $farm;
    }

    /**
     * Resolve the City + State row in MySQL and return the denormalized snapshot
     * persisted on the farm document. Decision D2 in the plan: queries never
     * cross databases — the snapshot makes farms self-sufficient on Mongo.
     */
    private function resolveGeoSnapshot(int $cityId): array
    {
        $city = City::with('state')->findOrFail($cityId);

        return [
            'state_id' => $city->state_id,
            'city_id' => $city->id,
            'state_uf' => $city->state->uf,
            'state_name' => $city->state->name,
            'city_name' => $city->name,
            'city_ibge_code' => $city->ibge_code,
        ];
    }
}
