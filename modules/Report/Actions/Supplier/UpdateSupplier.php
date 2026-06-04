<?php

namespace Modules\Report\Actions\Supplier;

use Modules\Shared\Contracts\DataTransferObject;
use MongoDB\Laravel\Eloquent\Model;
use Modules\Report\Supplier;

class UpdateSupplier
{
    /**
     * @param Supplier $model
     * @param SupplierDTO $dto
     * @return Supplier
     */
    public function execute(Model $model, DataTransferObject $dto): Supplier
    {
        $model->update(array_filter([
            'name' => $dto->name,
        ]));

        return $model;
    }
}
