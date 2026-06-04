<?php

use Modules\Report\Report;
use Modules\Tenant\Tenant;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function () {
    $this->tenantA = Tenant::factory()->create();
    $this->tenantB = Tenant::factory()->create();
    $this->farm = \Modules\Report\Farm::factory()->create();
    $this->category = \Modules\Report\Category::factory()->create();
});

describe('Sync Security', function () {
    it('pull returns 401 without token', function () {
        getJson(route('sync.pull'))->assertUnauthorized();
    });

    it('push returns 401 without token', function () {
        postJson(route('sync.push'), [
            'reports' => [],
            'report_lines' => [],
            'farms' => [],
            'farm_tenants' => [],
            'report_line_materials' => [],
        ])->assertUnauthorized();
    });

    it('pull returns only tenant-scoped data', function () {
        Report::query()->delete();
        $this->tenantA->reports()->saveMany(Report::factory()->count(2)->make());
        $this->tenantB->reports()->saveMany(Report::factory()->count(3)->make());

        $response = $this->actingAs($this->tenantA, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query(['models' => ['reports']]));

        $response->assertOk();
        $reports = $response->json('data.reports') ?? [];
        foreach ($reports as $report) {
            expect($report['tenant_id'] ?? null)->toBe((string) $this->tenantA->id);
        }
        expect(count($reports))->toBe(2);
    });
});
