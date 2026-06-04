<?php

namespace Modules\Report\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Report\Actions\Category\{CreateCategory, UpdateCategory};
use Modules\Report\Category;
use Modules\Report\Infrastructure\Http\Requests\CategoryRequest;
use Modules\Report\Infrastructure\Http\Resources\CategoryResource;
use Modules\Shared\Exceptions\{ForbiddenException, NotFoundException};
use Spatie\QueryBuilder\{AllowedFilter, QueryBuilder};
use Symfony\Component\HttpFoundation\Response;

class CategoryController extends Controller
{
    protected string $model = Category::class;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categories = QueryBuilder::for($this->model)
            ->allowedSorts(['created_at'])
            ->allowedIncludes([
                'reports',
                'materials',
            ])
            ->allowedFilters([
                AllowedFilter::scope('search', 'searchTerm'),
            ])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query());

        return CategoryResource::collection($categories)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CategoryRequest $request, CreateCategory $create)
    {
        $category = $create->execute($request->toDTO());

        return CategoryResource::make($category)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $category = QueryBuilder::for($this->model)
            ->allowedIncludes([
                'reports',
                'materials',
            ])
            ->findOr($id, fn() => throw new NotFoundException('Category not found'));

        return CategoryResource::make($category)->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CategoryRequest $request, string $id, UpdateCategory $update)
    {
        $category = Category::findOr($id, fn() => throw new NotFoundException('Category not found'));
        $category = $update->execute($category, $request->toDTO());

        return CategoryResource::make($category)->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        throw_if(!auth()->check(), ForbiddenException::class, 'This action is unauthorized.');

        $category = Category::findOr($id, fn() => throw new NotFoundException('Category not found'));
        $category->delete();

        return response()->noContent();
    }
}
