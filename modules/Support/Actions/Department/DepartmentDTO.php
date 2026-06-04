<?php

namespace Modules\Support\Actions\Department;

use Modules\Shared\Contracts\DataTransferObject;

readonly class DepartmentDTO implements DataTransferObject
{
    public function __construct(
        public ?string $name,
        public ?string $description,
    )
    {
        //
    }

    public static function fromArray(array $data): static
    {
        return new static(
            name: $data['name'] ?? null,
            description: $data['description'] ?? null,
        );
    }
}
