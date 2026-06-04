<?php

namespace Modules\Support\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Shared\Exceptions\ForbiddenException;
use Symfony\Component\HttpFoundation\Response;
use Modules\Support\Actions\{Tag\CreateTag, Tag\UpdateTag};
use Modules\Support\Http\Requests\TagRequest;
use Modules\Support\Http\Resources\TagResource;
use Modules\Support\Tag;
use Modules\Shared\Exceptions\NotFoundException;
use Spatie\QueryBuilder\{AllowedFilter, QueryBuilder};

class TagController extends Controller
{
    protected string $model = Tag::class;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tags = QueryBuilder::for($this->model)
            ->allowedSorts(['name', 'created_at'])
            ->allowedIncludes([
                'tickets',
            ])
            ->allowedFilters([
                AllowedFilter::scope('search'),
                AllowedFilter::scope('has_tickets')->nullable(),
            ])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query());

        return TagResource::collection($tags)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TagRequest $request, CreateTag $create)
    {
        $tag = $create->execute($request->toDTO());

        return TagResource::make($tag)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $tag = QueryBuilder::for($this->model)
            ->allowedIncludes([
                'tickets',
            ])
            ->findOr($id, fn() => throw new NotFoundException('Tag not found'));

        return TagResource::make($tag)->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TagRequest $request, string $id, UpdateTag $update)
    {
        $tag = Tag::findOr($id, fn() => throw new NotFoundException('Tag not found'));
        $tag = $update->execute($tag, $request->toDTO());

        return TagResource::make($tag)->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        throw_if(!auth()->check(), ForbiddenException::class, 'This action is unauthorized.');

        $tag = Tag::findOr($id, fn() => throw new NotFoundException('Tag not found'));
        $tag->delete();

        return response()->noContent();
    }
}
