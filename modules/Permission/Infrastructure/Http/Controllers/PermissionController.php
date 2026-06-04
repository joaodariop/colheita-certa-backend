<?php

namespace Modules\Permission\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Permission\Actions\Permission\{CreatePermission, UpdatePermission};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};
use Modules\Permission\Infrastructure\Http\Requests\PermissionRequest;
use Modules\Permission\Infrastructure\Http\Resources\PermissionResource;
use Modules\Permission\Permission;
use Modules\Shared\Exceptions\{BadRequestException, NotFoundException};
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class PermissionController extends Controller implements HasMiddleware
{
    protected string $model = Permission::class;

    public static function middleware(): array
    {
        return [
            'auth:sanctum',
            new Middleware(PermissionMiddleware::using('permission')),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $permissions = QueryBuilder::for($this->model)
            ->allowedSorts(['name', 'guard_name', 'created_at', 'updated_at'])
            ->allowedIncludes([
                'roles',
            ])
            ->allowedFilters([
                'name',
                'guard_name',
                AllowedFilter::scope('description'),
            ])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query());

        return PermissionResource::collection($permissions)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PermissionRequest $request, CreatePermission $create)
    {
        $permission = $create->execute($request->toDTO());

        return PermissionResource::make($permission)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $permission = QueryBuilder::for($this->model)
            ->allowedIncludes(['roles'])
            ->findOr($id, fn() => throw new NotFoundException('Permission not found'));

        return PermissionResource::make($permission)->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PermissionRequest $request, string $id, UpdatePermission $update)
    {
        $permission = QueryBuilder::for($this->model)
            ->findOr($id, fn() => throw new NotFoundException('Permission not found'));
        $permission = $update->execute($permission, $request->toDTO());

        return PermissionResource::make($permission)->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $permission = QueryBuilder::for($this->model)
            ->findOr($id, fn() => throw new NotFoundException('Permission not found'));

        throw_if(
            $permission->users()->count(),
            BadRequestException::class,
            'Permission cannot be deleted because it is assigned to users'
        );

        $permission->delete();

        return response()->noContent();
    }
}
