<?php

use Modules\Sync\Synchronization;
use Modules\Tenant\Tenant;
use Modules\User\User;
use function Pest\Laravel\getJson;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
    $this->adminUser = User::factory()->create();
});

describe('GET /api/sync/synchronizations/latest (admin)', function () {
    it('returns 401 without authentication', function () {
        getJson(route('sync.synchronization.latest'))->assertUnauthorized();
    });

    it('returns 401 when authenticated as tenant instead of user', function () {
        $response = $this->actingAs($this->tenant, 'sanctum')
            ->getJson(route('sync.synchronization.latest'));

        $response->assertUnauthorized();
    });

    it('returns paginated synchronizations when authenticated as user', function () {
        $this->tenant->synchronizations()->create([
            'type' => 'push',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->getJson(route('sync.synchronization.latest'));

        $response->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta']);
        expect($response->json('data'))->toBeArray();
        expect(count($response->json('data')))->toBeGreaterThanOrEqual(1);
    });

    it('supports per_page and page query params', function () {
        $this->tenant->synchronizations()->create([
            'type' => 'push',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->getJson(route('sync.synchronization.latest') . '?' . http_build_query(['per_page' => 5, 'page' => 1]));

        $response->assertOk()
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.current_page', 1);
    });

    it('supports filter by tenant_id', function () {
        $other = Tenant::factory()->create();
        $this->tenant->synchronizations()->create([
            'type' => 'push',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $other->synchronizations()->create([
            'type' => 'push',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->getJson(route('sync.synchronization.latest') . '?' . http_build_query(['filter' => ['tenant' => $this->tenant->id]]));

        $response->assertOk();
        $data = $response->json('data');
        expect($data)->toBeArray();
        foreach ($data as $item) {
            expect($item['tenant']['id'] ?? null)->toBe((string) $this->tenant->id);
        }
    });

    it('each synchronization has expected structure', function () {
        $this->tenant->synchronizations()->create([
            'type' => 'push',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser, 'sanctum')
            ->getJson(route('sync.synchronization.latest'));

        $response->assertOk();
        $first = $response->json('data.0');
        if ($first) {
            expect($first)->toHaveKeys(['_id', 'type', 'synced_at', 'created_at']);
        }
    });
});
