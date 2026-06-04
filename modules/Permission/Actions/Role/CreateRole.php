<?php

namespace Modules\Permission\Actions\Role;

use Modules\Permission\Role;
use Modules\Shared\Contracts\{CreateActionInterface, DataTransferObject};

class CreateRole implements CreateActionInterface
{
    /**
     * @param DataTransferObject<RoleDTO> $dto
     * @return Role
     */
    public function execute(DataTransferObject $dto): Role
    {
        $role = Role::create([
            'name' => $dto->name,
            'guard_name' => $dto->guardName,
        ]);

        $role->syncPermissions($dto->permissions);
        $role->load('permissions');

        return $role;
    }
}
