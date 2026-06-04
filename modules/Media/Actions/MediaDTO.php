<?php

namespace Modules\Media\Actions;

readonly class MediaDTO
{
    public function __construct(
        public string  $name,
        public string  $originalName,
        public string  $mime,
        public string  $path,
        public string  $disk,
        public string  $visibility,
        public string  $hash,
        public ?string $collection = null,
        public int     $size,
    )
    {
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'file_name' => $this->originalName,
            'mime_type' => $this->mime,
            'path' => $this->path,
            'disk' => $this->disk,
            'visibility' => $this->visibility,
            'file_hash' => $this->hash,
            'collection' => $this->collection,
            'size' => $this->size,
        ];
    }
}
