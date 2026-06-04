<?php

use Illuminate\Support\Facades\Route;

Route::apiResource('media', \Modules\Media\Infrastructure\Http\Controllers\MediaController::class)
    ->except(['update'])
    ->middleware(['auth:sanctum'])
    ->names('media');
