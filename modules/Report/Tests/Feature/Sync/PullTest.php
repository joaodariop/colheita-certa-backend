<?php

use Modules\Report\Report;
use Modules\Tenant\Tenant;
use function Pest\Laravel\getJson;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
    \Modules\Report\Farm::factory()->create();
    \Modules\Report\Category::factory()->create();
});

describe('Synchronizations (latest)', function () {
    it('requires authentication', function () {
        getJson(route('sync.synchronizations'))->assertUnauthorized();
    });

    it('returns last synchronization for tenant', function () {
        $this->tenant->synchronizations()->create(['type' => 'push', 'created_at' => now(), 'updated_at' => now()]);

        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.synchronizations'));

        $response->assertOk()
            ->assertJsonPath('type', 'push');
    });
});

describe('Pull Sync', function () {
    it('requires authentication', function () {
        getJson(route('sync.pull'))->assertUnauthorized();
    });

    it('returns data grouped by model', function () {
        Report::query()->delete();
        $this->tenant->reports()->saveMany(Report::factory()->count(2)->make());

        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.pull'));

        $response->assertOk()
            ->assertJsonStructure(['data' => ['reports']]);
        expect(count($response->json('data.reports')))->toBeGreaterThanOrEqual(2);
    });

    it('accepts models and from query params', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query([
                'models' => ['reports', 'farms'],
                'from' => '2025-01-01 00:00:00',
            ]));

        $response->assertOk()
            ->assertJsonStructure(['data']);
        expect($response->json('data'))->toBeArray();
    });

    it('validates models.* when provided', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query([
                'models' => ['reports', 'invalid_model'],
            ]));

        $response->assertUnprocessable();
    });
});
