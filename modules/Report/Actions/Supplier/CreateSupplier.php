<?php

namespace Modules\Report\Actions\Supplier;

use Modules\Report\Supplier;
use Modules\Shared\Contracts\{CreateActionInterface, DataTransferObject};

class CreateSupplier implements CreateActionInterface
{
    /**
     * @param SupplierDTO $dto
     * @return Supplier
     */
    public function execute(DataTransferObject $dto): Supplier
    {
        return Supplier::create([
            'name' => $dto->name,
        ]);
    }
}
