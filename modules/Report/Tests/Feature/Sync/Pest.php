<?php

use Modules\Sync\Synchronization;
use Modules\Tenant\Tenant;

require_once __DIR__ . '/Helpers.php';

/*
|--------------------------------------------------------------------------
| Sync tests use Report module Mongo + MySQL. Same as Report tests.
| beforeEach: clear Sync records (MySQL) so each test starts clean.
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    if (getenv('SKIP_REPORT_MODULE') === '1') {
        $this->markTestSkipped('Sync requires Report module (MongoDB).');
        return;
    }
    Synchronization::query()->delete();
});
