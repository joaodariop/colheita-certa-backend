<?php

namespace Modules\Report\Actions\Category;

use Modules\Report\Category;
use Modules\Shared\Contracts\{CreateActionInterface, DataTransferObject};

class CreateCategory implements CreateActionInterface
{
    /**
     * @param CategoryDTO $dto
     * @return Category
     */
    public function execute(DataTransferObject $dto): Category
    {
        return Category::create([
            'name' => $dto->name,
        ]);
    }
}
