<?php

use Modules\Report\Report;
use Modules\Tenant\Tenant;

function minimalReport(Tenant $creator, array $overrides = []): Report
{
    return Report::create(array_merge([
        'tenant_id' => $creator->id,
        'created_by_tenant_id' => $creator->id,
        'owner_tenant_id' => $creator->ownerTenantId(),
        'planting_date' => now()->toDateString(),
        'harvest_date' => now()->addMonths(3)->toDateString(),
        'fertilization' => 'test',
    ], $overrides));
}

// ================================================================
// Report::scopeOwnedBy
// ================================================================

it('ownedBy scope returns reports with matching owner_tenant_id', function () {
    $owner = Tenant::factory()->create();
    $other = Tenant::factory()->create();

    minimalReport($owner);
    minimalReport($owner);
    minimalReport($other);

    expect(Report::ownedBy($owner->id)->count())->toBe(2);
    expect(Report::ownedBy($other->id)->count())->toBe(1);
});

it('ownedBy scope falls back to tenant_id for legacy documents without owner_tenant_id', function () {
    $tenant = Tenant::factory()->create();

    // Simulate a legacy row with null owner_tenant_id
    Report::create([
        'tenant_id' => $tenant->id,
        'owner_tenant_id' => null,
        'created_by_tenant_id' => null,
        'planting_date' => now()->toDateString(),
        'harvest_date' => now()->addMonths(3)->toDateString(),
        'fertilization' => 'legacy',
    ]);

    expect(Report::ownedBy($tenant->id)->count())->toBe(1);
});

it('ownedBy scope resolves through the parent when member creates a report', function () {
    $owner = Tenant::factory()->create([
        'invite_quota' => 5,
        'contract_starts_at' => now()->subDay()->toDateString(),
        'contract_ends_at' => now()->addMonths(6)->toDateString(),
        'contract_status' => 'active',
    ]);
    $member = Tenant::factory()->create(['parent_tenant_id' => $owner->id]);

    minimalReport($member);

    // The report belongs to the owner, not the member, by ownership rule.
    expect(Report::ownedBy($owner->id)->count())->toBe(1);
    expect(Report::ownedBy($member->id)->count())->toBe(0);
});

// ================================================================
// Report::scopeCollectedBy
// ================================================================

it('collectedBy scope filters reports by the actual collector', function () {
    $owner = Tenant::factory()->create([
        'invite_quota' => 5,
        'contract_starts_at' => now()->subDay()->toDateString(),
        'contract_ends_at' => now()->addMonths(6)->toDateString(),
        'contract_status' => 'active',
    ]);
    $memberA = Tenant::factory()->create(['parent_tenant_id' => $owner->id]);
    $memberB = Tenant::factory()->create(['parent_tenant_id' => $owner->id]);

    minimalReport($memberA);
    minimalReport($memberA);
    minimalReport($memberB);

    expect(Report::collectedBy($memberA->id)->count())->toBe(2);
    expect(Report::collectedBy($memberB->id)->count())->toBe(1);
});

// ================================================================
// Backfill command
// ================================================================

it('backfill command fills owner_tenant_id on legacy reports', function () {
    $owner = Tenant::factory()->create([
        'invite_quota' => 5,
        'contract_starts_at' => now()->subDay()->toDateString(),
        'contract_ends_at' => now()->addMonths(6)->toDateString(),
        'contract_status' => 'active',
    ]);
    $member = Tenant::factory()->create(['parent_tenant_id' => $owner->id]);

    // Create a legacy report with only tenant_id set
    Report::create([
        'tenant_id' => $member->id,
        'owner_tenant_id' => null,
        'created_by_tenant_id' => null,
        'planting_date' => now()->toDateString(),
        'harvest_date' => now()->addMonths(3)->toDateString(),
        'fertilization' => 'legacy',
    ]);

    $this->artisan('tenants:backfill-ownership')
        ->expectsOutput('Live mode — writing to MongoDB.')
        ->assertSuccessful();

    $report = Report::where('tenant_id', $member->id)->first();
    expect($report->owner_tenant_id)->toBe($owner->id);
    expect($report->created_by_tenant_id)->toBe($member->id);
});

it('backfill command dry-run does not modify anything', function () {
    $tenant = Tenant::factory()->create();
    Report::create([
        'tenant_id' => $tenant->id,
        'owner_tenant_id' => null,
        'created_by_tenant_id' => null,
        'planting_date' => now()->toDateString(),
        'harvest_date' => now()->addMonths(3)->toDateString(),
        'fertilization' => 'dry',
    ]);

    $this->artisan('tenants:backfill-ownership --dry-run')
        ->expectsOutput('DRY RUN — no writes.')
        ->assertSuccessful();

    $report = Report::where('tenant_id', $tenant->id)->first();
    expect($report->owner_tenant_id)->toBeNull();
});
