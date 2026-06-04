<?php

use Modules\Tenant\Tenant;

if (!function_exists('actingAsTenant')) {
    function actingAsTenant(Tenant $tenant): \Pest\Laravel\PendingRequest
    {
        return test()->actingAs($tenant, 'sanctum');
    }
}

if (!function_exists('syncPush')) {
    /**
     * @param array<string, array<int, array<string, mixed>>> $payload
     */
    function syncPush(array $payload, Tenant $tenant): \Illuminate\Testing\TestResponse
    {
        return actingAsTenant($tenant)->postJson(route('sync.push'), $payload);
    }
}

if (!function_exists('syncPull')) {
    /**
     * @param array{models?: array<string>, from?: string} $query
     */
    function syncPull(Tenant $tenant, array $query = []): \Illuminate\Testing\TestResponse
    {
        return actingAsTenant($tenant)->getJson(route('sync.pull') . '?' . http_build_query($query));
    }
}

if (!function_exists('assertPulledContains')) {
    function assertPulledContains(\Illuminate\Testing\TestResponse $response, string $modelKey, array $expectedSubset): void
    {
        $response->assertOk();
        $data = $response->json('data');
        test()->assertArrayHasKey($modelKey, $data);
        $items = $data[$modelKey];
        test()->assertIsArray($items);
        $found = false;
        foreach ($items as $item) {
            foreach ($expectedSubset as $key => $value) {
                if (!isset($item[$key]) || $item[$key] !== $value) {
                    continue 2;
                }
            }
            $found = true;
            break;
        }
        test()->assertTrue($found, 'Expected subset not found in pulled ' . $modelKey . ': ' . json_encode($expectedSubset));
    }
}

if (!function_exists('assertPushedAck')) {
    function assertPushedAck(\Illuminate\Testing\TestResponse $response, ?string $expectedType = 'push'): void
    {
        $response->assertOk();
        test()->assertArrayHasKey('_id', $response->json());
        if ($expectedType !== null) {
            test()->assertEquals($expectedType, $response->json('type'));
        }
    }
}
