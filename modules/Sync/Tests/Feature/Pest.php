<?php

use Modules\Sync\Synchronization;

/*
|--------------------------------------------------------------------------
| Sync API tests: require Report module (MongoDB + MySQL). Clear syncs per test.
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    if (getenv('SKIP_REPORT_MODULE') === '1') {
        $this->markTestSkipped('Sync requires Report module (MongoDB).');
        return;
    }
    Synchronization::query()->delete();
});
