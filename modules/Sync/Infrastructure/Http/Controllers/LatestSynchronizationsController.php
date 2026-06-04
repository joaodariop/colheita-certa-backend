<?php

namespace Modules\Sync\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Sync\Infrastructure\Http\Resources\SynchronizationResource;
use Modules\Sync\Synchronization;
use Spatie\QueryBuilder\{AllowedFilter, QueryBuilder};

class LatestSynchronizationsController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        $synchronizations = QueryBuilder::for(Synchronization::class)
            ->defaultSort('-created_at')
            ->allowedSorts(['created_at'])
            ->with([
                'tenant',
            ])
            ->allowedFilters([
                AllowedFilter::exact('tenant', 'tenant_id'),
                AllowedFilter::scope('type', 'ofType'),
            ])
            ->paginate(
                perPage: request()->query('per_page', 15),
                page: request()->query('page', 1),
            )
            ->appends(request()->query());

        return SynchronizationResource::collection($synchronizations)->response();
    }
}
