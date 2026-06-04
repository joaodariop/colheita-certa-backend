<?php

namespace Modules\Support\Actions\Tag;

use Illuminate\Database\Eloquent\Model;
use Modules\Support\Tag;
use Modules\Shared\Contracts\{DataTransferObject, UpdateActionInterface};

class UpdateTag implements UpdateActionInterface
{
    /**
     * @param Tag $model
     * @param TagDTO $dto
     * @return Tag
     */
    public function execute(Model $model, DataTransferObject $dto): Tag
    {
        $model->update(array_filter([
            'name' => $dto->name,
        ]));

        return $model;
    }
}
