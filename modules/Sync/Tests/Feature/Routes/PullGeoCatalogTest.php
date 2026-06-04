<?php

use Modules\Geo\Infrastructure\Database\Seeders\CitiesSeeder;
use Modules\Geo\Infrastructure\Database\Seeders\StatesSeeder;
use Modules\Tenant\Tenant;
use function Pest\Laravel\getJson;

beforeEach(function () {
    (new StatesSeeder())->run();
    (new CitiesSeeder())->run();
});

describe('GET /api/sync/pull — geo catalog conditional download', function () {
    it('includes states and cities when no X-Geo-Version header is sent', function () {
        $tenant = Tenant::factory()->create();

        $response = $this->actingAs($tenant, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query([
                'models' => ['states', 'cities'],
            ]));

        $response->assertOk();
        $data = $response->json('data');

        expect($data)->toHaveKey('states');
        expect(count($data['states']))->toBe(27);

        expect($data)->toHaveKey('cities');
        expect(count($data['cities']))->toBeGreaterThan(5560);

        // Guard against the regression where states leaked into cities under
        // a single bucket (id-collision bug between MySQL auto-increment ids).
        // Every state row must carry a region marker; no city row should.
        foreach ($data['states'] as $row) {
            expect($row)->toHaveKeys(['id', 'ibge_code', 'uf', 'name', 'region']);
            expect($row['region'])->not->toBeNull();
        }

        $sampleCity = $data['cities'][0];
        expect($sampleCity)->toHaveKeys(['id', 'ibge_code', 'state_id', 'name', 'name_normalized']);
        expect($sampleCity['state_id'])->not->toBeNull();
    });

    it('skips states and cities when X-Geo-Version matches the server version', function () {
        $tenant = Tenant::factory()->create();

        $response = $this->actingAs($tenant, 'sanctum')
            ->withHeaders(['X-Geo-Version' => 'ibge-2026.05'])
            ->getJson(route('sync.pull') . '?' . http_build_query([
                'models' => ['states', 'cities'],
            ]));

        $response->assertOk();
        $data = $response->json('data');

        expect($data)->not->toHaveKey('states');
        expect($data)->not->toHaveKey('cities');
    });

    it('returns the catalog when X-Geo-Version is stale', function () {
        $tenant = Tenant::factory()->create();

        $response = $this->actingAs($tenant, 'sanctum')
            ->withHeaders(['X-Geo-Version' => 'ibge-2024.01'])
            ->getJson(route('sync.pull') . '?' . http_build_query([
                'models' => ['states', 'cities'],
            ]));

        $response->assertOk();
        $data = $response->json('data');

        expect($data)->toHaveKey('states');
        expect(count($data['states']))->toBe(27);
    });

    it('always exposes geo_version in the meta payload', function () {
        $tenant = Tenant::factory()->create();

        $response = $this->actingAs($tenant, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query([
                'models' => ['farms'],
            ]));

        $response->assertOk();
        expect($response->json('meta.geo_version'))->toBe('ibge-2026.05');
        expect($response->json('meta.geo_catalog_skipped'))->toBeFalse();
    });

    it('flags geo_catalog_skipped=true when client sends matching version', function () {
        $tenant = Tenant::factory()->create();

        $response = $this->actingAs($tenant, 'sanctum')
            ->withHeaders(['X-Geo-Version' => 'ibge-2026.05'])
            ->getJson(route('sync.pull') . '?' . http_build_query([
                'models' => ['farms'],
            ]));

        $response->assertOk();
        expect($response->json('meta.geo_catalog_skipped'))->toBeTrue();
    });
});
