<?php

namespace Modules\Report\Actions\Category;

use Modules\Shared\Contracts\DataTransferObject;
use MongoDB\Laravel\Eloquent\Model;
use Modules\Report\Category;

class UpdateCategory
{
    /**
     * @param Category $model
     * @param CategoryDTO $dto
     * @return Category
     */
    public function execute(Model $model, DataTransferObject $dto): Category
    {
        $model->update(array_filter([
            'name' => $dto->name,
        ]));

        return $model;
    }
}
