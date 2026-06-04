<?php

use Modules\Tenant\Tenant;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
});

describe('Sync Validation', function () {
    it('pull requires models to be valid when provided', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query(['models' => ['invalid']]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['models.0']);
    });

    it('pull accepts valid from date format', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query([
                'from' => '2025-01-15 10:30:00',
            ]));

        $response->assertOk();
    });

    it('push rejects disallowed top-level keys', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')
            ->postJson(route('sync.push'), [
                'reports' => [],
                'unknown_entity' => [],
            ]);

        $response->assertUnprocessable();
    });

    it('push accepts empty arrays for all allowed keys', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')
            ->postJson(route('sync.push'), [
                'reports' => [],
                'report_lines' => [],
                'farms' => [],
                'farm_tenants' => [],
                'report_line_materials' => [],
            ]);

        $response->assertSuccessful();
    });
});
