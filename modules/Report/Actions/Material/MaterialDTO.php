<?php

namespace Modules\Report\Actions\Material;

use Modules\Shared\Contracts\DataTransferObject;

readonly class MaterialDTO implements DataTransferObject
{
    public function __construct(
        public ?string $name,
        public ?string $species,
        public ?string $commonName,
        public ?float  $sackWeight,
        public ?string $categoryId,
        public ?string $supplierId,
    )
    {
        //
    }

    public static function fromArray(array $data): static
    {
        return new static(
            name: $data['name'] ?? null,
            species: $data['species'] ?? null,
            commonName: $data['common_name'] ?? null,
            sackWeight: $data['sack_weight'] ?? null,
            categoryId: $data['category_id'] ?? null,
            supplierId: $data['supplier_id'] ?? null,
        );
    }
}
