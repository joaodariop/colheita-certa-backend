<?php

namespace Modules\Media\Actions;

use Illuminate\Support\Arr;
use Modules\Media\Media;

class CreateMedia
{
    public function execute(MediaDTO $dto, ?callable $callback = null): Media
    {
        $data = $dto->toArray();

        $media = Media::firstOrCreate(
            Arr::only($data, ['file_hash']),
            Arr::except($data, ['file_hash'])
        );

        if ($callback) {
            $callback($media);
        }

        return $media;
    }
}
