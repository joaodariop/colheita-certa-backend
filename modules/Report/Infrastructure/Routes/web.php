<?php

use Illuminate\Support\Facades\Route;
use Modules\Shared\Infrastructure\Http\Controllers\FileDownloadController;

Route::get('reports/download', FileDownloadController::class)
    ->name('report.export.download')
    ->middleware(['check_user_token']);
