<?php

namespace Modules\Report\Actions\Material;

use Modules\Report\Material;
use Modules\Shared\Contracts\{CreateActionInterface, DataTransferObject};

class CreateMaterial implements CreateActionInterface
{
    /**
     * @param MaterialDTO $dto
     * @return Material
     */
    public function execute(DataTransferObject $dto): Material
    {
        return Material::create([
            'name' => $dto->name,
            'species' => $dto->species,
            'common_name' => $dto->commonName,
            'sack_weight' => $dto->sackWeight,
            'category_id' => $dto->categoryId,
            'supplier_id' => $dto->supplierId,
        ]);
    }
}
