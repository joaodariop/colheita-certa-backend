<?php

use function Pest\Laravel\getJson;

describe('GET /api/sync/status (público)', function () {
    it('returns 200 and sync available without authentication', function () {
        $response = getJson(route('sync.status'));

        $response->assertOk()
            ->assertJsonPath('sync', 'available');
    });

    it('returns JSON with expected structure', function () {
        $response = getJson(route('sync.status'));

        $response->assertOk()
            ->assertJsonStructure(['sync']);
    });
});
