<?php

namespace Modules\Support\Actions\Tag;

use Modules\Shared\Contracts\DataTransferObject;

readonly class TagDTO implements DataTransferObject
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
