<?php

namespace Modules\Permission\Actions\Permission;

use Illuminate\Database\Eloquent\Model;
use Modules\Permission\Permission;
use Modules\Shared\Contracts\{DataTransferObject, UpdateActionInterface};

class UpdatePermission implements UpdateActionInterface
{
    /**
     * @param Permission $model
     * @param PermissionDTO $dto
     * @return Permission
     */
    public function execute(Model $model, DataTransferObject $dto): Permission
    {
        $model->update(array_filter([
            'name' => $dto->name,
            'guard_name' => $dto->guardName,
            'description' => $dto->description,
        ]));

        $model->syncChanges();
        $model->load('roles');

        return $model;
    }
}
