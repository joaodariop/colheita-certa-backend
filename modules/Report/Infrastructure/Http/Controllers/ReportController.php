<?php

namespace Modules\Report\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Report\Actions\Report\{CreateReport, UpdateReport};
use Modules\Report\Infrastructure\Http\Requests\ReportRequest;
use Modules\Report\Infrastructure\Http\Resources\ReportResource;
use Modules\Report\Report;
use Modules\Shared\Exceptions\NotFoundException;
use Spatie\QueryBuilder\{AllowedFilter, AllowedInclude, QueryBuilder};
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    protected string $model = Report::class;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $reports = QueryBuilder::for($this->model)
            ->allowedSorts(['planting_date', 'harvest_date', 'created_at'])
            ->allowedIncludes([
                AllowedInclude::relationship('tenant'),
                AllowedInclude::relationship('farm'),
                AllowedInclude::relationship('category'),
                AllowedInclude::relationship('lines.materials'),
                AllowedInclude::relationship('exports.statuses'),
                AllowedInclude::relationship('exports.status'),
                AllowedInclude::relationship('media'),
            ])
            ->allowedFilters([
                AllowedFilter::exact('tenant', 'tenant_id'),
                AllowedFilter::exact('farm', 'farm_id'),
                AllowedFilter::exact('category', 'category_id'),
                AllowedFilter::exact('planting_date'),
                AllowedFilter::exact('harvest_date'),
                AllowedFilter::exact('kind'),
                AllowedFilter::scope('search', 'searchTerm'),
                AllowedFilter::scope('materials', 'byMaterials')

            ])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query());

        return ReportResource::collection($reports)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ReportRequest $request, CreateReport $create)
    {
        $report = $create->execute($request->toDTO());

        return ReportResource::make($report)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $report = QueryBuilder::for($this->model)
            ->allowedIncludes([
                AllowedInclude::relationship('tenant'),
                AllowedInclude::relationship('farm'),
                AllowedInclude::relationship('category'),
                AllowedInclude::relationship('lines.materials.material.supplier'),
                AllowedInclude::relationship('exports.statuses'),
                AllowedInclude::relationship('exports.status'),
                AllowedInclude::relationship('media'),
            ])
            ->findOr($id, fn() => throw new NotFoundException('Report not found'));

        return ReportResource::make($report)->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ReportRequest $request, string $id, UpdateReport $update)
    {
        $report = Report::findOr($id, fn() => throw new NotFoundException('Report not found'));
        $report = $update->execute($report, $request->toDTO());

        return ReportResource::make($report)->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
