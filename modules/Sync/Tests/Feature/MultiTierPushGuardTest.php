<?php

use Modules\Payment\Enums\SubscriptionStatusEnum;
use Modules\Payment\Subscription;
use Modules\Payment\SubscriptionStatus;
use Modules\Plan\Plan;
use Modules\Report\Report;
use Modules\Tenant\Tenant;
use function Pest\Laravel\postJson;

function pushPayload(array $reports = [], array $farms = [], array $farmTenants = []): array
{
    return [
        'reports' => $reports,
        'report_lines' => [],
        'farms' => $farms,
        'farm_tenants' => $farmTenants,
        'report_line_materials' => [],
    ];
}

function reportItem(string $id, array $overrides = []): array
{
    return array_merge([
        '_id' => $id,
        'planting_date' => now()->toDateString(),
        'harvest_date' => now()->addMonths(3)->toDateString(),
        'fertilization' => 'test',
    ], $overrides);
}

function attachActiveRcSubscription(Tenant $tenant): void
{
    $plan = Plan::create([
        'name' => 'Individual',
        'slug' => 'individual-'.uniqid(),
        'price' => 3990,
        'billing_cycle' => 'monthly',
        'active' => true,
    ]);
    $subscription = Subscription::create([
        'tenant_id' => $tenant->id,
        'plan_id' => $plan->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addMonth()->toDateString(),
    ]);
    SubscriptionStatus::create([
        'subscription_id' => $subscription->id,
        'status' => SubscriptionStatusEnum::ACTIVE,
    ]);
}

function makeOwnerWithContractForSyncGuard(int $quota = 5): Tenant
{
    return Tenant::factory()->create([
        'invite_quota' => $quota,
        'contract_starts_at' => now()->subDays(10)->toDateString(),
        'contract_ends_at' => now()->addMonths(6)->toDateString(),
        'contract_status' => 'active',
    ]);
}

// ================================================================
// Free tenant quota enforcement
// ================================================================

it('accepts all 3 reports for a free tenant with 0 existing reports', function () {
    $tenant = Tenant::factory()->create(['report_limit' => 3]);

    $response = $this->actingAs($tenant, 'sanctum')
        ->postJson(route('sync.push'), pushPayload(reports: [
            reportItem('r1'),
            reportItem('r2'),
            reportItem('r3'),
        ]));

    $response->assertOk();
    $response->assertJsonCount(3, 'accepted.reports');
    $response->assertJsonCount(0, 'rejected');
    expect(Report::where('created_by_tenant_id', $tenant->id)->count())->toBe(3);
});

it('accepts the first 3 and rejects the remaining 2 when free tenant sends 5', function () {
    $tenant = Tenant::factory()->create(['report_limit' => 3]);

    $response = $this->actingAs($tenant, 'sanctum')
        ->postJson(route('sync.push'), pushPayload(reports: [
            reportItem('r1'),
            reportItem('r2'),
            reportItem('r3'),
            reportItem('r4'),
            reportItem('r5'),
        ]));

    $response->assertOk();
    $response->assertJsonCount(3, 'accepted.reports');
    $response->assertJsonCount(2, 'rejected');
    $response->assertJsonPath('rejected.0.reason', 'limit_exceeded');
    $response->assertJsonPath('rejected.0.id', 'r4');
    $response->assertJsonPath('rejected.1.id', 'r5');
    expect(Report::where('created_by_tenant_id', $tenant->id)->count())->toBe(3);
});

it('rejects new reports when free tenant already has reports filling the limit', function () {
    $tenant = Tenant::factory()->create(['report_limit' => 3]);

    // Pre-existing reports
    for ($i = 0; $i < 2; $i++) {
        Report::create([
            'tenant_id' => $tenant->id,
            'created_by_tenant_id' => $tenant->id,
            'owner_tenant_id' => $tenant->id,
            'planting_date' => now()->toDateString(),
            'harvest_date' => now()->addMonths(3)->toDateString(),
            'fertilization' => "existing-{$i}",
        ]);
    }

    $response = $this->actingAs($tenant, 'sanctum')
        ->postJson(route('sync.push'), pushPayload(reports: [
            reportItem('r-new-1'),
            reportItem('r-new-2'),
            reportItem('r-new-3'),
        ]));

    $response->assertOk();
    $response->assertJsonCount(1, 'accepted.reports');
    $response->assertJsonCount(2, 'rejected');
    expect(Report::where('created_by_tenant_id', $tenant->id)->count())->toBe(3);
});

// ================================================================
// Individual and corporate: unlimited
// ================================================================

it('accepts unlimited reports for a tenant with an active RC subscription', function () {
    $tenant = Tenant::factory()->create(['report_limit' => 3]);
    attachActiveRcSubscription($tenant);

    $response = $this->actingAs($tenant->fresh(), 'sanctum')
        ->postJson(route('sync.push'), pushPayload(reports: [
            reportItem('r1'), reportItem('r2'), reportItem('r3'),
            reportItem('r4'), reportItem('r5'), reportItem('r6'),
        ]));

    $response->assertOk();
    $response->assertJsonCount(6, 'accepted.reports');
    $response->assertJsonCount(0, 'rejected');
});

it('accepts unlimited reports for a corporate owner', function () {
    $owner = makeOwnerWithContractForSyncGuard();
    $owner->update(['report_limit' => 3]);

    $response = $this->actingAs($owner->fresh(), 'sanctum')
        ->postJson(route('sync.push'), pushPayload(reports: [
            reportItem('r1'), reportItem('r2'), reportItem('r3'),
            reportItem('r4'), reportItem('r5'),
        ]));

    $response->assertOk();
    $response->assertJsonCount(5, 'accepted.reports');
});

it('accepts unlimited reports for a member inheriting corporate access', function () {
    $owner = makeOwnerWithContractForSyncGuard();
    $member = Tenant::factory()->create([
        'parent_tenant_id' => $owner->id,
        'report_limit' => 3,
    ]);

    $response = $this->actingAs($member, 'sanctum')
        ->postJson(route('sync.push'), pushPayload(reports: [
            reportItem('r1'), reportItem('r2'), reportItem('r3'),
            reportItem('r4'), reportItem('r5'),
        ]));

    $response->assertOk();
    $response->assertJsonCount(5, 'accepted.reports');
});

// ================================================================
// Ownership normalization
// ================================================================

it('forces owner_tenant_id to the parent when a member pushes a report', function () {
    $owner = makeOwnerWithContractForSyncGuard();
    $member = Tenant::factory()->create(['parent_tenant_id' => $owner->id]);

    $response = $this->actingAs($member, 'sanctum')
        ->postJson(route('sync.push'), pushPayload(reports: [
            reportItem('r-member-1'),
        ]));

    $response->assertOk();
    $report = Report::where('_id', 'r-member-1')->first();
    expect($report->owner_tenant_id)->toBe($owner->id);
    expect($report->created_by_tenant_id)->toBe($member->id);
    expect($report->tenant_id)->toBe($member->id);
});

it('silently ignores a spoofed tenant_id payload and uses the authenticated tenant', function () {
    $attacker = Tenant::factory()->create(['report_limit' => 3]);
    $victim = Tenant::factory()->create();

    $response = $this->actingAs($attacker, 'sanctum')
        ->postJson(route('sync.push'), pushPayload(reports: [
            reportItem('r-spoofed', [
                'tenant_id' => $victim->id,
                'owner_tenant_id' => $victim->id,
                'created_by_tenant_id' => $victim->id,
            ]),
        ]));

    $response->assertOk();
    $report = Report::where('_id', 'r-spoofed')->first();
    expect($report->tenant_id)->toBe($attacker->id);
    expect($report->owner_tenant_id)->toBe($attacker->id);
    expect($report->created_by_tenant_id)->toBe($attacker->id);
});

// ================================================================
// Contract gate
// ================================================================

it('blocks a push with 403 when the owner contract is suspended', function () {
    $owner = makeOwnerWithContractForSyncGuard();
    $owner->update(['contract_status' => 'suspended']);

    $response = $this->actingAs($owner->fresh(), 'sanctum')
        ->postJson(route('sync.push'), pushPayload(reports: [reportItem('r1')]));

    $response->assertForbidden();
    $response->assertJsonPath('reason', 'contract_suspended');
});

it('blocks a push with 403 when a member parent contract has expired', function () {
    $owner = Tenant::factory()->create([
        'invite_quota' => 5,
        'contract_starts_at' => now()->subMonths(2)->toDateString(),
        'contract_ends_at' => now()->subDay()->toDateString(),
        'contract_status' => 'expired',
    ]);
    $member = Tenant::factory()->create(['parent_tenant_id' => $owner->id]);

    $response = $this->actingAs($member, 'sanctum')
        ->postJson(route('sync.push'), pushPayload(reports: [reportItem('r1')]));

    $response->assertForbidden();
});

it('allows a member with expired parent to push when they own an active RC subscription', function () {
    $owner = Tenant::factory()->create([
        'invite_quota' => 5,
        'contract_starts_at' => now()->subMonths(2)->toDateString(),
        'contract_ends_at' => now()->subDay()->toDateString(),
        'contract_status' => 'expired',
    ]);
    $member = Tenant::factory()->create(['parent_tenant_id' => $owner->id]);
    attachActiveRcSubscription($member);

    $response = $this->actingAs($member->fresh(), 'sanctum')
        ->postJson(route('sync.push'), pushPayload(reports: [
            reportItem('r1'), reportItem('r2'),
        ]));

    $response->assertOk();
    $response->assertJsonCount(2, 'accepted.reports');
});
