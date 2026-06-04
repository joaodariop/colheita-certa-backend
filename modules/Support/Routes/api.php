<?php

use Illuminate\Support\Facades\Route;

Route::prefix('support')->as('support.')->middleware(['auth:sanctum'])->group(function () {

    Route::get('tickets/statuses', \Modules\Support\Http\Controllers\TicketStatusController::class)->name('tickets.statuses');
    Route::get('tickets/priorities', \Modules\Support\Http\Controllers\TicketPriorityController::class)->name('tickets.priorities');
    Route::apiResource('tickets.replies', \Modules\Support\Http\Controllers\TicketReplyController::class)->shallow();
    Route::apiResource('tickets', \Modules\Support\Http\Controllers\TicketController::class);

    Route::apiResource('departments.tickets', \Modules\Support\Http\Controllers\DepartmentTicketController::class)->shallow()->only('index');
    Route::apiResource('departments', \Modules\Support\Http\Controllers\DepartmentController::class);

    Route::apiResource('tags.tickets', \Modules\Support\Http\Controllers\TagTicketController::class)->shallow()->only(['index']);
    Route::post('tags/{ticket}', [\Modules\Support\Http\Controllers\TagTicketController::class, 'store'])
        ->name('tags.tickets.store');
    Route::apiResource('tags', \Modules\Support\Http\Controllers\TagController::class);

});

