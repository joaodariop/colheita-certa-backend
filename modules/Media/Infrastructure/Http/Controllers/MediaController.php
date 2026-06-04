<?php

namespace Modules\Media\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\{AllowedFilter, AllowedInclude, QueryBuilder};
use Modules\Shared\Exceptions\NotFoundException;
use Modules\Media\Actions\{CreateMedia, UploadMedia};
use Modules\Media\Infrastructure\Http\Requests\UploadRequest;
use Modules\Media\Infrastructure\Http\Resources\MediaResource;
use Modules\Media\Media;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    protected string $model = Media::class;
    protected string $resource = MediaResource::class;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return QueryBuilder::for($this->model)
            ->allowedSorts(['created_at', 'size'])
            ->allowedIncludes([
                AllowedInclude::relationship('relations'),
            ])
            ->allowedFilters([
                AllowedFilter::scope('model', 'related_table'),
                AllowedFilter::scope('model_id', 'related_id'),
                'mime_type',
                'disk',
                'visibility',
                'file_hash',
                'collection',
            ])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query())
            ->toResourceCollection($this->resource)
            ->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UploadRequest $request, UploadMedia $upload, CreateMedia $create)
    {
        try {
            $uploader = $upload->fromRequest($request)
                ->when($request->input('path'), fn($class, $value) => $class->setPath($value))
                ->when($request->input('disk'), fn($class, $value) => $class->setDisk($value))
                ->when($request->input('visibility'), fn($class, $value) => $class->setVisibility($value));

            if ($existingMedia = Media::where('file_hash', $uploader->getFileHash())->first()) {
                $existingMedia->attachTo($request->model, $request->model_id);
                return $existingMedia->toResource($this->resource)->response()->setStatusCode(Response::HTTP_OK);
            }

            $uploader->upload();

            return \DB::transaction(
                fn() => $create->execute($uploader->toDTO(), fn($media) => $media->attachTo($request->model, $request->model_id))
            )->toResource($this->resource)->response()->setStatusCode(Response::HTTP_CREATED);
        } catch (\Throwable $th) {
            if (isset($uploader)) {
                $uploader->delete();
            }

            return response()->json([
                'error' => app()->isLocal() ? $th->getMessage() : 'Error uploading file',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return QueryBuilder::for($this->model)
            ->allowedIncludes([
                AllowedInclude::relationship('relations'),
            ])
            ->findOr($id, fn() => throw new NotFoundException('Media not found'))
            ->toResource($this->resource)
            ->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $media = Media::findOr($id, fn() => throw new NotFoundException('Media not found'));

        if ($media->path && \Storage::exists($media->path)) {
            \Storage::delete($media->path);
        }

        $media->forceDelete();

        return response()->noContent();
    }
}
