<?php

namespace Modules\Support\Actions\Tag;

use Modules\Support\Tag;
use Modules\Shared\Contracts\{CreateActionInterface, DataTransferObject};

class CreateTag implements CreateActionInterface
{
    /**
     * @param TagDTO $dto
     * @return Tag
     */
    public function execute(DataTransferObject $dto): Tag
    {
        return Tag::create([
            'name' => $dto->name,
        ]);
    }
}
