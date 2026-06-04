<?php

use Illuminate\Support\Facades\Route;

// Admin Audit Log — exposes Spatie ActivityLog read-only for the admin panel.
// Sprint AP-15. Permission: audit.read.
Route::prefix('admin')->as('admin.')->middleware(['auth:sanctum'])->group(function () {
    Route::get(
        'audit-log',
        [\Modules\Shared\Infrastructure\Http\Controllers\Admin\ActivityLogController::class, 'index'],
    )->name('audit-log.index');

    Route::get(
        'audit-log/{id}',
        [\Modules\Shared\Infrastructure\Http\Controllers\Admin\ActivityLogController::class, 'show'],
    )->name('audit-log.show');
});
