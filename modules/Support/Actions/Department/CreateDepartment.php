<?php

namespace Modules\Support\Actions\Department;

use Modules\Support\Department;
use Modules\Shared\Contracts\{CreateActionInterface, DataTransferObject};

class CreateDepartment implements CreateActionInterface
{
    /**
     * @param DepartmentDTO $dto
     * @return Department
     */
    public function execute(DataTransferObject $dto): Department
    {
        return Department::create([
            'name' => $dto->name,
            'description' => $dto->description,
        ]);
    }
}
