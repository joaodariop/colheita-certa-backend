<?php

namespace Modules\Report\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Report\Actions\Farm\{CreateFarm, UpdateFarm};
use Modules\Report\Farm;
use Modules\Report\Infrastructure\Http\Requests\FarmRequest;
use Modules\Report\Infrastructure\Http\Resources\FarmResource;
use Modules\Shared\Exceptions\NotFoundException;
use Spatie\QueryBuilder\{AllowedFilter, QueryBuilder};
use Symfony\Component\HttpFoundation\Response;

class FarmController extends Controller
{
    protected string $model = Farm::class;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $farms = QueryBuilder::for($this->model)
            ->allowedSorts(['created_at'])
            ->allowedIncludes([
                'reports',
                'tenant',
                'media',
            ])
            ->allowedFilters([
                AllowedFilter::scope('search', 'searchTerm'),
            ])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query());

        return FarmResource::collection($farms)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(FarmRequest $request, CreateFarm $create)
    {
        $farm = $create->execute($request->toDTO());

        return FarmResource::make($farm)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $farm = QueryBuilder::for($this->model)
            ->allowedIncludes([
                'reports',
                'tenant',
                'media',
            ])
            ->findOr($id, fn() => throw new NotFoundException('Farm not found'));

        return FarmResource::make($farm)->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(FarmRequest $request, string $id, UpdateFarm $update)
    {
        $farm = Farm::findOr($id, fn() => throw new NotFoundException('Farm not found'));
        $farm = $update->execute($farm, $request->toDTO());

        return FarmResource::make($farm)->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
