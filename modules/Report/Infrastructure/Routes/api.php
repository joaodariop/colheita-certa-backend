<?php

use Illuminate\Support\Facades\Route;

Route::apiResource('categories', \Modules\Report\Infrastructure\Http\Controllers\CategoryController::class);
Route::apiResource('suppliers', \Modules\Report\Infrastructure\Http\Controllers\SupplierController::class);
Route::apiResource('materials', \Modules\Report\Infrastructure\Http\Controllers\MaterialController::class);

Route::middleware(['auth:sanctum'])->group(function () {
    Route::apiResource('farms', \Modules\Report\Infrastructure\Http\Controllers\FarmController::class)
        ->except('destroy');

    Route::apiResource('reports.lines', \Modules\Report\Infrastructure\Http\Controllers\ReportLineController::class)
        ->shallow()
        ->except('destroy');

    Route::apiResource('reports', \Modules\Report\Infrastructure\Http\Controllers\ReportController::class)
        ->except('destroy');

    Route::get('reports/{report}/pdf/{type?}', \Modules\Report\Infrastructure\Http\Controllers\ReportPdfDownloadController::class)
        ->name('reports.pdf.download')
        ->where(['type' => 'field_harvest|technical_visit']);

    Route::post('farm-tenants', \Modules\Report\Infrastructure\Http\Controllers\AttachFarmTenantsController::class);
});
