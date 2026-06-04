<?php

use Modules\Tenant\Tenant;
use function Pest\Laravel\getJson;

describe('GET /api/sync/catalog-version', function () {
    it('returns 401 without authentication', function () {
        getJson(route('sync.catalog.version'))->assertUnauthorized();
    });

    it('returns the IBGE dataset version for a tenant', function () {
        $tenant = Tenant::factory()->create();

        $response = $this->actingAs($tenant, 'sanctum')
            ->getJson(route('sync.catalog.version'));

        $response->assertOk();
        expect($response->json('geo'))->toBe('ibge-2026.05');
    });
});
