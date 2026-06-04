<?php

namespace Modules\Permission\Actions\Permission;

use Modules\Permission\Permission;
use Modules\Shared\Contracts\{CreateActionInterface, DataTransferObject};

class CreatePermission implements CreateActionInterface
{
    /**
     * @param DataTransferObject<PermissionDTO> $dto
     * @return Permission
     */
    public function execute(DataTransferObject $dto): Permission
    {
        return Permission::create([
            'name' => $dto->name,
            'guard_name' => $dto->guardName,
            'description' => $dto->description,
        ]);
    }
}
