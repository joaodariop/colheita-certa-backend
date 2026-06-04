<?php

namespace Modules\Permission\Actions\Permission;

use Modules\Shared\Contracts\DataTransferObject;

readonly class PermissionDTO implements DataTransferObject
{
    public function __construct(
        public ?string $name,
        public ?string $guardName,
        public ?string $description,
    )
    {
        //
    }

    public static function fromArray(array $data): static
    {
        return new static(
            name: $data['name'] ?? null,
            guardName: $data['guard_name'] ?? null,
            description: $data['description'] ?? null,
        );
    }
}
