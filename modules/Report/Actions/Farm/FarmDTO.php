<?php

namespace Modules\Report\Actions\Farm;

use Modules\Shared\Contracts\DataTransferObject;

class FarmDTO implements DataTransferObject
{
    public function __construct(
        public ?string $name,
        public ?string $owner,
        public ?string $technician,
        public ?string $tenantId,
        public ?int $stateId = null,
        public ?int $cityId = null,
    ) {
    }

    public static function fromArray(array $data): static
    {
        return new static(
            name: $data['name'] ?? null,
            owner: $data['owner'] ?? null,
            technician: $data['technician'] ?? null,
            tenantId: $data['tenant_id'] ?? null,
            stateId: isset($data['state_id']) ? (int) $data['state_id'] : null,
            cityId: isset($data['city_id']) ? (int) $data['city_id'] : null,
        );
    }
}
