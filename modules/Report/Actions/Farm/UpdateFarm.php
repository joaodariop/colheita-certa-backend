<?php

namespace Modules\Report\Actions\Farm;

use Modules\Geo\City;
use Modules\Report\Farm;
use Modules\Shared\Contracts\DataTransferObject;
use MongoDB\Laravel\Eloquent\Model;

class UpdateFarm
{
    /**
     * @param Farm $model
     * @param FarmDTO $dto
     * @return Farm
     */
    public function execute(Model $model, DataTransferObject $dto): Farm
    {
        $payload = array_filter([
            'name' => $dto->name,
            'owner' => $dto->owner,
            'technician' => $dto->technician,
        ]);

        if ($dto->cityId !== null) {
            $payload = array_merge($payload, $this->resolveGeoSnapshot($dto->cityId));
        }

        $model->update($payload);

        return $model;
    }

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
