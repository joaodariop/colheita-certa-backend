<?php

use Illuminate\Support\Facades\Route;
use Modules\Sync\Infrastructure\Http\Controllers\{
    CatalogVersionController,
    LatestSynchronizationsController,
    PullController,
    PushController,
    SynchronizationController,
    SyncStatusController
};

Route::prefix('sync')->as('sync.')->group(function() {
    Route::get('status', SyncStatusController::class)->name('status');
});

Route::prefix('sync')->as('sync.')->middleware(['auth:sanctum', 'tenant'])->group(function() {

    Route::get('synchronizations', SynchronizationController::class)->name('synchronizations');

    Route::get('pull', PullController::class)->name('pull');

    Route::post('push', PushController::class)->name('push');

    Route::get('catalog-version', CatalogVersionController::class)->name('catalog.version');

});

Route::prefix('sync')->as('sync.')->middleware(['auth:sanctum', 'admin'])->group(function() {
    Route::get('synchronizations/latest', LatestSynchronizationsController::class)->name('synchronization.latest');
});
