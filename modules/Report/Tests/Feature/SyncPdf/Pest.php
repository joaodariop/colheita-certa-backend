<?php

use Illuminate\Support\Facades\Storage;
use Modules\Sync\Synchronization;
use Modules\Tenant\Tenant;

/*
|--------------------------------------------------------------------------
| Sync + PDF tests. Use Report Mongo + Storage fake. QUEUE_CONNECTION=sync
| so jobs run in process. Parent Pest clears Mongo collections.
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    if (getenv('SKIP_REPORT_MODULE') === '1') {
        $this->markTestSkipped('Sync+PDF requires Report module (MongoDB).');
        return;
    }
    Storage::fake('local');
    Synchronization::query()->delete();
});
