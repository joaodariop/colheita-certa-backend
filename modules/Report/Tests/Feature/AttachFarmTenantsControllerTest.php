<?php

use Modules\Report\Farm;
use Modules\Report\FarmTenant;
use Modules\Tenant\Tenant;
use function Pest\Laravel\{actingAs, postJson};

beforeEach(function () {
    Farm::factory()->create();
});

describe('Attach Farm Tenants', function () {
    it('requires authentication', function () {
        postJson('/api/farm-tenants', ['farms_id' => []])
            ->assertUnauthorized();
    });

    it('validates farms_id is required', function () {
        $tenant = Tenant::factory()->create();

        actingAs($tenant, 'sanctum')
            ->postJson('/api/farm-tenants', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['farms_id']);
    });

    it('can attach tenant to farms when sending valid farm ids', function () {
        $tenant = Tenant::factory()->create();
        $farm1 = Farm::factory()->create();
        $farm2 = Farm::factory()->create();
        FarmTenant::whereIn('farm_id', [$farm1->id, $farm2->id])->delete();

        $response = actingAs($tenant, 'sanctum')
            ->postJson('/api/farm-tenants', ['farms_id' => [$farm1->id, $farm2->id]]);

        $response->assertCreated()
            ->assertJsonCount(2);
    });
});
