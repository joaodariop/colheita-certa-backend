<?php

namespace Modules\Permission\Actions\Role;

use Illuminate\Database\Eloquent\Model;
use Modules\Permission\Role;
use Modules\Shared\Contracts\{DataTransferObject, UpdateActionInterface};

class UpdateRole implements UpdateActionInterface
{
    /**
     * @param Role $model
     * @param RoleDTO $dto
     * @return Role
     */
    public function execute(Model $model, DataTransferObject $dto): Role
    {
        $model->update(array_filter([
            'name' => $dto->name,
            'guard_name' => $dto->guardName,
        ]));

        $model->syncPermissions($dto->permissions);
        $model->load('permissions');

        return $model;
    }
}
