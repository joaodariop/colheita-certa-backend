<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('permissions/guards', \Modules\Permission\Infrastructure\Http\Controllers\GuardController::class);

    Route::apiResource('permissions', \Modules\Permission\Infrastructure\Http\Controllers\PermissionController::class)
        ->except([
            'show',
        ]);

    Route::apiResource('roles', \Modules\Permission\Infrastructure\Http\Controllers\RoleController::class)
        ->except([
            'show',
        ]);
});
