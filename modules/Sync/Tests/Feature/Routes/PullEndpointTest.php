<?php

use Modules\Report\Report;
use Modules\Tenant\Tenant;
use function Pest\Laravel\getJson;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
    \Modules\Report\Farm::factory()->create();
    \Modules\Report\Category::factory()->create();
});

describe('GET /api/sync/pull (tenant)', function () {
    it('returns 401 without authentication', function () {
        getJson(route('sync.pull'))->assertUnauthorized();
    });

    it('returns data grouped by model with default models', function () {
        Report::query()->delete();
        $this->tenant->reports()->saveMany(Report::factory()->count(2)->make());

        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.pull'));

        $response->assertOk()
            ->assertJsonStructure(['data']);
        expect($response->json('data'))->toBeArray();
        expect($response->json('data.reports'))->toBeArray();
        expect(count($response->json('data.reports')))->toBeGreaterThanOrEqual(2);
    });

    it('accepts models query param and returns data only for requested models', function () {
        Report::query()->delete();
        $this->tenant->reports()->saveMany(Report::factory()->count(1)->make());

        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query(['models' => ['reports', 'farms']]));

        $response->assertOk()
            ->assertJsonStructure(['data']);
        $data = $response->json('data');
        expect($data)->toHaveKey('reports');
        expect($data['reports'])->toBeArray();
        expect(count($data['reports']))->toBeGreaterThanOrEqual(1);
        // farms may be absent when empty; only requested keys appear in data
    });

    it('accepts from query param for incremental sync', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query([
                'models' => ['reports'],
                'from' => '2025-01-01 00:00:00',
            ]));

        $response->assertOk()
            ->assertJsonStructure(['data']);
    });

    it('returns 422 when models contain invalid value', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query(['models' => ['reports', 'invalid_model']]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['models.1']);
    });

    it('returns only data scoped to the authenticated tenant', function () {
        Report::query()->delete();
        $tenantB = Tenant::factory()->create();
        $this->tenant->reports()->saveMany(Report::factory()->count(2)->make());
        $tenantB->reports()->saveMany(Report::factory()->count(3)->make());

        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query(['models' => ['reports']]));

        $response->assertOk();
        $reports = $response->json('data.reports') ?? [];
        foreach ($reports as $report) {
            expect($report['tenant_id'] ?? null)->toBe((string) $this->tenant->id);
        }
        expect(count($reports))->toBe(2);
    });
});
