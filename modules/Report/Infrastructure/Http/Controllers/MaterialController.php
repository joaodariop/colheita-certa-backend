<?php

namespace Modules\Report\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Report\Actions\Material\{CreateMaterial, UpdateMaterial};
use Modules\Report\Infrastructure\Http\Requests\MaterialRequest;
use Modules\Report\Infrastructure\Http\Resources\MaterialResource;
use Modules\Report\Material;
use Modules\Shared\Exceptions\{ForbiddenException, NotFoundException};
use Spatie\QueryBuilder\{AllowedFilter, QueryBuilder};
use Symfony\Component\HttpFoundation\Response;

class MaterialController extends Controller
{
    protected string $model = Material::class;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $materials = QueryBuilder::for($this->model)
            ->allowedSorts(['created_at', 'name'])
            ->allowedIncludes([
                'category',
                'supplier',
            ])
            ->allowedFilters([
                AllowedFilter::scope('search', 'searchTerm'),
                AllowedFilter::exact('category_id'),
                AllowedFilter::exact('supplier_id'),
            ])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query());

        return MaterialResource::collection($materials)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(MaterialRequest $request, CreateMaterial $create)
    {
        $material = $create->execute($request->toDTO());

        return MaterialResource::make($material)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $material = QueryBuilder::for($this->model)
            ->allowedIncludes([
                'category',
                'supplier',
            ])
            ->findOr($id, fn() => throw new NotFoundException('Material not found'));

        return MaterialResource::make($material)->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(MaterialRequest $request, string $id, UpdateMaterial $update)
    {
        $material = Material::findOr($id, fn() => throw new NotFoundException('Material not found'));
        $material = $update->execute($material, $request->toDTO());

        return MaterialResource::make($material)->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        throw_if(!auth()->check(), ForbiddenException::class, 'This action is unauthorized.');

        $material = Material::findOr($id, fn() => throw new NotFoundException('Material not found'));
        $material->delete();

        return response()->noContent();
    }
}
