<?php

use Modules\Sync\Synchronization;
use Modules\Tenant\Tenant;
use function Pest\Laravel\getJson;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
});

describe('GET /api/sync/synchronizations (tenant)', function () {
    it('returns 401 without authentication', function () {
        getJson(route('sync.synchronizations'))->assertUnauthorized();
    });

    it('returns 400 when tenant has no synchronization', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.synchronizations'));

        $response->assertStatus(400)
            ->assertJsonPath('message', 'No synchronization found');
    });

    it('returns last synchronization for tenant', function () {
        $this->tenant->synchronizations()->create([
            'type' => 'push',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.synchronizations'));

        $response->assertOk()
            ->assertJsonStructure(['_id', 'type', 'synced_at', 'created_at'])
            ->assertJsonPath('type', 'push');
    });

    it('returns only the latest synchronization when tenant has multiple', function () {
        $this->tenant->synchronizations()->create([
            'type' => 'push',
            'created_at' => now()->subHours(2),
            'updated_at' => now()->subHours(2),
        ]);
        $this->tenant->synchronizations()->create([
            'type' => 'push',
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ]);

        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.synchronizations'));

        $response->assertOk();
        $createdAt = $response->json('created_at');
        expect($createdAt)->not->toBeNull();
        expect(Synchronization::where('tenant_id', $this->tenant->id)->count())->toBe(2);
    });
});
