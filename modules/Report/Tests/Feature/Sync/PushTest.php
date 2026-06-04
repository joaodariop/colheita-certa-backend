<?php

use Modules\Report\Report;
use Modules\Sync\Synchronization;
use Modules\Tenant\Tenant;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
    $this->farm = \Modules\Report\Farm::factory()->create();
    $this->category = \Modules\Report\Category::factory()->create();
});

describe('Push Sync', function () {
    it('requires authentication', function () {
        postJson(route('sync.push'), [
            'reports' => [],
            'report_lines' => [],
            'farms' => [],
            'farm_tenants' => [],
            'report_line_materials' => [],
        ])->assertUnauthorized();
    });

    it('persists new report and returns sync ack', function () {
        $reportId = (string) \Illuminate\Support\Str::uuid();
        $payload = [
            'reports' => [
                [
                    '_id' => $reportId,
                    'tenant_id' => (string) $this->tenant->id,
                    'farm_id' => (string) $this->farm->id,
                    'category_id' => (string) $this->category->id,
                    'planting_date' => '2025-01-01',
                    'harvest_date' => '2025-06-01',
                    'fertilization' => 'Test fertilization',
                ],
            ],
            'report_lines' => [],
            'farms' => [],
            'farm_tenants' => [],
            'report_line_materials' => [],
        ];

        $response = $this->actingAs($this->tenant, 'sanctum')
            ->postJson(route('sync.push'), $payload);

        $response->assertSuccessful()
            ->assertJsonPath('type', 'push')
            ->assertJsonStructure(['_id', 'created_at']);

        $report = Report::find($reportId);
        expect($report)->not->toBeNull();
        expect($report->synced_at)->not->toBeNull();

        expect(Synchronization::where('tenant_id', $this->tenant->id)->count())->toBe(1);
    });

    it('is idempotent: same push twice does not duplicate report', function () {
        $reportId = (string) \Illuminate\Support\Str::uuid();
        $payload = [
            'reports' => [
                [
                    '_id' => $reportId,
                    'tenant_id' => (string) $this->tenant->id,
                    'farm_id' => (string) $this->farm->id,
                    'category_id' => (string) $this->category->id,
                    'planting_date' => '2025-01-01',
                    'harvest_date' => '2025-06-01',
                    'fertilization' => 'First',
                ],
            ],
            'report_lines' => [],
            'farms' => [],
            'farm_tenants' => [],
            'report_line_materials' => [],
        ];

        $this->actingAs($this->tenant, 'sanctum')->postJson(route('sync.push'), $payload)->assertSuccessful();
        $this->actingAs($this->tenant, 'sanctum')->postJson(route('sync.push'), $payload)->assertSuccessful();

        expect(Report::where('_id', $reportId)->count())->toBe(1);
    });

    it('rejects payload with disallowed top-level key', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')
            ->postJson(route('sync.push'), [
                'reports' => [],
                'invalid_key' => [],
            ]);

        $response->assertUnprocessable();
    });
});
