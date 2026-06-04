<?php

namespace Modules\Report\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Report\Actions\ReportLine\{CreateReportLine, UpdateReportLine};
use Modules\Report\Infrastructure\Http\Requests\ReportLineRequest;
use Modules\Report\Infrastructure\Http\Resources\ReportLineResource;
use Modules\Report\Report;
use Modules\Report\ReportLine;
use Modules\Shared\Exceptions\NotFoundException;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class ReportLineController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Report $report)
    {
        $lines = QueryBuilder::for($report->lines())
            ->allowedSorts(['created_at'])
            ->defaultSort('created_at')
            ->allowedIncludes([
                'report',
                'materials',
                'media',
            ])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query());

        return ReportLineResource::collection($lines)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ReportLineRequest $request, Report $report, CreateReportLine $create)
    {
        $line = $create->execute($report, $request->toDTO());

        return ReportLineResource::make($line)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $line = QueryBuilder::for(ReportLine::class)
            ->allowedIncludes([
                'report',
                'materials',
                'media',
            ])
            ->findOr($id, fn() => throw new NotFoundException('Report line not found'));

        return ReportLineResource::make($line)->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ReportLineRequest $request, string $id, UpdateReportLine $update)
    {
        $line = ReportLine::findOr($id, fn() => throw new NotFoundException('Report line not found'));
        $line = $update->execute($line, $request->toDTO());

        return ReportLineResource::make($line)->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
