<?php

namespace Modules\Support\Actions\Department;

use Illuminate\Database\Eloquent\Model;
use Modules\Support\Department;
use Modules\Shared\Contracts\{DataTransferObject, UpdateActionInterface};

class UpdateDepartment implements UpdateActionInterface
{
    /**
     * @param Department $model
     * @param DepartmentDTO $dto
     * @return Department
     */
    public function execute(Model $model, DataTransferObject $dto): Department
    {
        $model->update(array_filter([
            'name' => $dto->name,
            'description' => $dto->description,
        ]));

        return $model;
    }
}
