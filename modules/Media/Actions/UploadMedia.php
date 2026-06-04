<?php

namespace Modules\Media\Actions;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\{Request, UploadedFile};
use Illuminate\Support\Traits\Conditionable;

class UploadMedia
{
    use Conditionable;

    private Request $request;
    private UploadedFile $file;
    private string $path;
    private string $disk;
    private string $visibility;
    private string $algo;
    private string $fileHash;
    private string $filePath;
    private FilesystemAdapter $storage;

    public function fromRequest(Request $request): self
    {
        $this->request = $request;
        $this->initialize();

        return $this;
    }

    public function upload(): void
    {
        $this->filePath = $this->storage->putFileAs($this->path, $this->file, $this->file->hashName(), $this->visibility);
    }

    public function toDTO(): MediaDTO
    {
        return new MediaDTO(
            name: $this->file->hashName(),
            originalName: $this->file->getClientOriginalName(),
            mime: $this->file->getClientMimeType(),
            path: $this->filePath,
            disk: $this->disk,
            visibility: $this->visibility,
            hash: $this->fileHash,
            collection: $this->request->collection ?? null,
            size: $this->file->getSize(),
        );
    }

    public function delete(): void
    {
        if (! empty($this->filePath) && $this->storage->exists($this->filePath)) {
            $this->storage->delete($this->filePath);
        }
    }

    public function setPath(string $path): self
    {
        $this->path = $this->resolvePath($path);
        return $this;
    }

    public function setDisk(string $disk): self
    {
        $this->disk = $disk;
        return $this;
    }

    public function setVisibility(string $visibility): self
    {
        $this->visibility = $visibility;
        return $this;
    }

    public function setAlgo(string $algo): self
    {
        $this->algo = $algo;
        return $this;
    }

    public function getFile(): UploadedFile
    {
        return $this->file;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getDisk(): string
    {
        return $this->disk;
    }

    public function getVisibility(): string
    {
        return $this->visibility;
    }

    public function getAlgo(): string
    {
        return $this->algo;
    }

    public function getFileHash(): string
    {
        return $this->fileHash;
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    protected function initialize(): void
    {
        $this->file         = $this->request->file('file');
        $this->path         = $this->resolvePath($this->request->path ?? config('media.uploads.default_path'));
        $this->disk         = $this->request->disk ?? config('filesystems.default');
        $this->visibility   = $this->request->visibility ?? config('media.uploads.visibility');
        $this->algo         = $this->request->algo ?? config('media.uploads.hash');

        $this->fileHash     = hash_file($this->algo, $this->file->getRealPath());
        $this->storage      = \Storage::disk($this->disk);
    }

    private function resolvePath(string $path): string
    {
        return rtrim($path, '/');
    }
}
