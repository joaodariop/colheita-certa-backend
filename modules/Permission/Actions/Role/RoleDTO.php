<?php

namespace Modules\Permission\Actions\Role;

use Modules\Shared\Contracts\DataTransferObject;

readonly class RoleDTO implements DataTransferObject
{
    public function __construct(
        public ?string $name,
        public ?string $guardName,
        public ?array  $permissions = [],
    )
    {
        //
    }

    public static function fromArray(array $data): static
    {
        return new static(
            name: $data['name'] ?? null,
            guardName: $data['guard_name'] ?? null,
            permissions: $data['permissions'] ?? [],
        );
    }
}
