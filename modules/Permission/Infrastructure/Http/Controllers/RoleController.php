<?php

namespace Modules\Permission\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Permission\Actions\Role\{CreateRole, UpdateRole};
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};
use Modules\Permission\Infrastructure\Http\Requests\RoleRequest;
use Modules\Permission\Infrastructure\Http\Resources\RoleResource;
use Modules\Permission\Role;
use Modules\Shared\Exceptions\NotFoundException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\Response;

class RoleController extends Controller implements HasMiddleware
{
    protected string $model = Role::class;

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
        $roles = QueryBuilder::for($this->model)
            ->allowedSorts(['name', 'guard_name', 'created_at', 'updated_at'])
            ->allowedIncludes([
                'permissions'
            ])
            ->allowedFilters([
                'name',
                'guard_name',
            ])
            ->paginate(
                perPage: request()->get('per_page', 15),
                page: request()->get('page', 1)
            )
            ->appends(request()->query());

        return RoleResource::collection($roles)->response();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RoleRequest $request, CreateRole $create)
    {
        $role = $create->execute($request->toDTO());

        return RoleResource::make($role)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $role = QueryBuilder::for($this->model)
            ->allowedIncludes(['permissions'])
            ->findOr($id, fn() => throw new NotFoundException('Role not found'));

        return (new RoleResource($role))->response();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(RoleRequest $request, string $id, UpdateRole $update)
    {
        $role = QueryBuilder::for($this->model)
            ->findOr($id, fn() => throw new NotFoundException('Role not found'));
        $role = $update->execute($role, $request->toDTO());

        return RoleResource::make($role)->response();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $role = QueryBuilder::for($this->model)
            ->findOr($id, fn() => throw new NotFoundException('Role not found'));

        $role->delete();

        return response()->noContent();
    }
}
