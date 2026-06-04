<?php

namespace Modules\Report\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Report\Actions\Supplier\{CreateSupplier, UpdateSupplier};
use Modules\Report\Infrastructure\Http\Requests\SupplierRequest;
use Modules\Report\Infrastructure\Http\Resources\SupplierResource;
use Modules\Report\Supplier;
use Modules\Shared\Exceptions\{ForbiddenException, NotFoundException};
use Spatie\QueryBuilder\{AllowedFilter, QueryBuilder};
use Symfony\Component\HttpFoundation\Response;

class SupplierController extends Controller
{
    protected string $model = Supplier::class;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $suppliers = QueryBuilder::for($this->model)
            ->allowedSorts(['created_at'])
            ->allowedIncludes([
                'materials',
            ])
            ->allowedFilters([
                AllowedFilter::scope('search'),
            ])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query());

        return SupplierResource::collection($suppliers)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SupplierRequest $request, CreateSupplier $create)
    {
        $supplier = $create->execute($request->toDTO());

        return SupplierResource::make($supplier)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $supplier = QueryBuilder::for($this->model)
            ->allowedIncludes([
                'materials',
            ])
            ->findOr($id, fn() => throw new NotFoundException('Supplier not found'));

        return SupplierResource::make($supplier)->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SupplierRequest $request, string $id, UpdateSupplier $update)
    {
        $supplier = Supplier::findOr($id, fn() => throw new NotFoundException('Supplier not found'));
        $supplier = $update->execute($supplier, $request->toDTO());

        return SupplierResource::make($supplier)->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        throw_if(!auth()->check(), ForbiddenException::class, 'This action is unauthorized.');

        $supplier = Supplier::findOr($id, fn() => throw new NotFoundException('Supplier not found'));
        $supplier->delete();

        return response()->noContent();
    }
}
