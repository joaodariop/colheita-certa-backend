<?php

namespace Modules\Report\Actions\Category;

use Modules\Shared\Contracts\DataTransferObject;

readonly class CategoryDTO implements DataTransferObject
{
    public function __construct(
        public ?string $name,
    )
    {
        //
    }

    public static function fromArray(array $data): static
    {
        return new static(
            name: $data['name'] ?? null,
        );
    }
}
