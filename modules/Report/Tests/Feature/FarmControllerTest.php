<?php

use Modules\Report\Farm;
use Modules\Tenant\Tenant;
use function Pest\Laravel\{actingAs, getJson, postJson, putJson};

beforeEach(function () {
    Farm::factory()->create();
});

describe('List Farms', function () {
    it('can list farms when authenticated', function () {
        $tenant = Tenant::factory()->create();
        Farm::factory()->count(3)->create();

        actingAs($tenant, 'sanctum')
            ->getJson(route('farms.index'))
            ->assertOk()
            ->assertJsonStructure(['data']);
    });

    it('cant list farms if not authenticated', function () {
        getJson(route('farms.index'))
            ->assertUnauthorized();
    });

    it('can paginate farms', function () {
        $tenant = Tenant::factory()->create();
        Farm::factory()->count(20)->create();

        actingAs($tenant, 'sanctum')
            ->getJson(route('farms.index', ['per_page' => 5, 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.current_page', 2);
    });
});

describe('Show Farm', function () {
    it('can show a farm when authenticated', function () {
        $tenant = Tenant::factory()->create();
        $farm = Farm::factory()->create();

        actingAs($tenant, 'sanctum')
            ->getJson(route('farms.show', $farm->id))
            ->assertOk()
            ->assertJsonFragment(['_id' => $farm->id, 'name' => $farm->name]);
    });

    it('cant show a farm if not authenticated', function () {
        $farm = Farm::factory()->create();

        getJson(route('farms.show', $farm->id))
            ->assertUnauthorized();
    });

    it('returns 404 for non-existent farm', function () {
        $tenant = Tenant::factory()->create();
        $fakeId = '00000000-0000-0000-0000-000000000000';

        actingAs($tenant, 'sanctum')
            ->getJson(route('farms.show', $fakeId))
            ->assertNotFound();
    });
});

describe('Create Farm', function () {
    it('can create a farm when authenticated', function () {
        $tenant = Tenant::factory()->create();
        $payload = [
            'name' => 'Fazenda Teste',
            'owner' => 'João Silva',
            'technician' => 'Maria Santos',
            'tenant_id' => $tenant->id,
        ];

        actingAs($tenant, 'sanctum')
            ->postJson(route('report.farms.store'), $payload)
            ->assertCreated()
            ->assertJsonFragment(['name' => 'Fazenda Teste']);

        $this->assertTrue(Farm::where('name', 'Fazenda Teste')->exists());
    });

    it('BE-3: ignora tenant_id spoofado no body e usa ownerTenantId do auth', function () {
        $attacker = Tenant::factory()->create();
        $victim = Tenant::factory()->create();

        actingAs($attacker, 'sanctum')
            ->postJson(route('report.farms.store'), [
                'name' => 'Fazenda Spoof',
                'tenant_id' => $victim->id,
            ])
            ->assertCreated();

        $farm = Farm::where('name', 'Fazenda Spoof')->first();
        expect($farm)->not->toBeNull();

        $tenantLink = $farm->farmTenants()->first();
        expect($tenantLink->tenant_id)->toBe($attacker->id);
        expect($tenantLink->tenant_id)->not->toBe($victim->id);
    });

    it('BE-3: member cria farm sob owner (parent_tenant_id) em vez de si mesmo', function () {
        $owner = Tenant::factory()->create([
            'invite_quota' => 5,
            'contract_status' => 'active',
            'contract_starts_at' => now()->subDays(10)->toDateString(),
            'contract_ends_at' => now()->addMonths(6)->toDateString(),
        ]);
        $member = Tenant::factory()->create(['parent_tenant_id' => $owner->id]);

        actingAs($member, 'sanctum')
            ->postJson(route('report.farms.store'), [
                'name' => 'Fazenda do Owner via Member',
                'tenant_id' => $member->id, // attacker-ish: member tentando gravar em seu próprio id
            ])
            ->assertCreated();

        $farm = Farm::where('name', 'Fazenda do Owner via Member')->first();
        $tenantLink = $farm->farmTenants()->first();
        expect($tenantLink->tenant_id)->toBe($owner->id);
    });

    it('cant create a farm if not authenticated', function () {
        postJson(route('report.farms.store'), ['name' => 'Fazenda'])
            ->assertUnauthorized();
    });

    it('validates required name', function () {
        $tenant = Tenant::factory()->create();

        actingAs($tenant, 'sanctum')
            ->postJson(route('report.farms.store'), ['owner' => 'João'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    });
});

describe('Update Farm', function () {
    it('can update a farm when authenticated', function () {
        $tenant = Tenant::factory()->create();
        $farm = Farm::factory()->create();

        actingAs($tenant, 'sanctum')
            ->putJson(route('farms.update', $farm->id), ['name' => 'Fazenda Atualizada'])
            ->assertOk()
            ->assertJsonFragment(['name' => 'Fazenda Atualizada']);
    });

    it('cant update a farm if not authenticated', function () {
        $farm = Farm::factory()->create();

        putJson(route('farms.update', $farm->id), ['name' => 'Novo Nome'])
            ->assertUnauthorized();
    });

    it('returns 404 when updating non-existent farm', function () {
        $tenant = Tenant::factory()->create();
        $fakeId = '00000000-0000-0000-0000-000000000000';

        actingAs($tenant, 'sanctum')
            ->putJson(route('farms.update', $fakeId), ['name' => 'Nome'])
            ->assertNotFound();
    });
});
