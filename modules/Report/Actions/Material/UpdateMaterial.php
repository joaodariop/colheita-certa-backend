<?php

namespace Modules\Report\Actions\Material;

use Modules\Report\Material;
use Modules\Shared\Contracts\DataTransferObject;
use MongoDB\Laravel\Eloquent\Model;

class UpdateMaterial
{
    /**
     * @param Material $model
     * @param MaterialDTO $dto
     * @return Material
     */
    public function execute(Model $model, DataTransferObject $dto): Material
    {
        $model->update(array_filter([
            'name' => $dto->name,
            'species' => $dto->species,
            'common_name' => $dto->commonName,
            'sack_weight' => $dto->sackWeight,
            'category_id' => $dto->categoryId,
            'supplier_id' => $dto->supplierId,
        ]));

        return $model;
    }
}
