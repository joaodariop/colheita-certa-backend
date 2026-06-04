<?php

use Modules\Report\Report;
use Modules\Tenant\Tenant;
use function Pest\Laravel\postJson;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
    $this->farm = \Modules\Report\Farm::factory()->create();
    $this->category = \Modules\Report\Category::factory()->create();
});

describe('Sync + PDF errors and permissions', function () {
    it('push without auth returns 401', function () {
        postJson(route('sync.push'), [
            'reports' => [],
            'report_lines' => [],
            'farms' => [],
            'farm_tenants' => [],
            'report_line_materials' => [],
        ])->assertUnauthorized();
    });

    it('push with invalid key returns 422', function () {
        $this->actingAs($this->tenant, 'sanctum')
            ->postJson(route('sync.push'), [
                'reports' => [],
                'invalid_key' => [],
            ])
            ->assertUnprocessable();
    });

    it('push with empty allowed keys creates sync record', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')
            ->postJson(route('sync.push'), [
                'reports' => [],
                'report_lines' => [],
                'farms' => [],
                'farm_tenants' => [],
                'report_line_materials' => [],
            ]);

        $response->assertSuccessful();
        expect(\Modules\Sync\Synchronization::where('tenant_id', $this->tenant->id)->count())->toBeGreaterThan(0);
    });
});
