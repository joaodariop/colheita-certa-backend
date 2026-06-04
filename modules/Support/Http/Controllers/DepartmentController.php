<?php

namespace Modules\Support\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Support\Actions\Department\{CreateDepartment, UpdateDepartment};
use Modules\Support\Department;
use Modules\Support\Http\Requests\DepartmentRequest;
use Modules\Support\Http\Resources\DepartmentResource;
use Modules\Shared\Exceptions\{ForbiddenException, NotFoundException};
use Spatie\QueryBuilder\{AllowedFilter, QueryBuilder};
use Symfony\Component\HttpFoundation\Response;

class DepartmentController extends Controller
{
    protected string $model = Department::class;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $departments = QueryBuilder::for($this->model)
            ->allowedSorts(['name', 'created_at'])
            ->allowedIncludes([
                'tickets',
            ])
            ->allowedFilters([
                AllowedFilter::scope('search'),
            ])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query());

        return DepartmentResource::collection($departments)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(DepartmentRequest $request, CreateDepartment $create)
    {
        $department = $create->execute($request->toDTO());

        return DepartmentResource::make($department)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $department = QueryBuilder::for($this->model)
            ->allowedIncludes([
                'tickets',
            ])
            ->findOr($id, fn() => throw new NotFoundException('Department not found'));

        return DepartmentResource::make($department)->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(DepartmentRequest $request, string $id, UpdateDepartment $update)
    {
        $department = Department::findOr($id, fn() => throw new NotFoundException('Department not found'));
        $department = $update->execute($department, $request->toDTO());

        return DepartmentResource::make($department)->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        throw_if(!auth()->check(), ForbiddenException::class, 'This action is unauthorized.');

        $department = Department::findOr($id, fn() => throw new NotFoundException('Department not found'));
        $department->delete();

        return response()->noContent();
    }
}
