<?php

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Report module tests require MongoDB. Um único phpunit.xml roda todos
| os testes (MySQL + Mongo). Use: ./vendor/bin/sail test
|--------------------------------------------------------------------------
*/

beforeAll(function () {
    if (getenv('SKIP_REPORT_MODULE') === '1') {
        return;
    }
    Artisan::call('migrate:fresh', ['--force' => true]);
    RefreshDatabaseState::$migrated = true;
});

beforeEach(function () {
    if (getenv('SKIP_REPORT_MODULE') === '1') {
        $this->markTestSkipped('Módulo Report desativado. Rode com Sail (MongoDB) ou use phpunit.xml padrão.');
        return;
    }
    try {
        $db = DB::connection('mongodb')->getMongoDB();
        $collections = [
            'report_export_statuses',
            'report_exports',
            'report_line_materials',
            'report_lines',
            'reports',
            'farm_tenants',
            'farms',
            'categories',
            'materials',
            'suppliers',
        ];
        foreach ($collections as $name) {
            try {
                $db->selectCollection($name)->deleteMany([]);
            } catch (\Throwable) {
                // Collection may not exist yet
            }
        }
    } catch (\Throwable) {
        // MongoDB not available (e.g. SKIP_REPORT_MODULE run)
    }
});
