<?php

use Modules\Geo\City;
use Modules\Geo\Infrastructure\Database\Seeders\CitiesSeeder;
use Modules\Geo\Infrastructure\Database\Seeders\StatesSeeder;
use Modules\Geo\State;
use Modules\Report\Farm;
use Modules\Tenant\Tenant;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

beforeEach(function () {
    Farm::query()->delete();
    (new StatesSeeder())->run();
    (new CitiesSeeder())->run();
});

describe('Farm creation with Geo IBGE snapshot', function () {
    it('persists denormalized state_uf + city_name on the farm document', function () {
        $tenant = Tenant::factory()->create();

        $sp = State::where('uf', 'SP')->first();
        $saoPaulo = City::where('ibge_code', '3550308')->first();

        $response = actingAs($tenant, 'sanctum')->postJson(route('report.farms.store'), [
            'name' => 'Sítio Boa Esperança',
            'owner' => 'José da Silva',
            'technician' => 'Maria Souza',
            'state_id' => $sp->id,
            'city_id' => $saoPaulo->id,
        ]);

        $response->assertCreated();

        $farm = Farm::where('name', 'Sítio Boa Esperança')->first();
        expect($farm)->not->toBeNull();
        expect($farm->state_id)->toBe($sp->id);
        expect($farm->city_id)->toBe($saoPaulo->id);
        expect($farm->state_uf)->toBe('SP');
        expect($farm->state_name)->toBe('São Paulo');
        expect($farm->city_name)->toBe('São Paulo');
        expect($farm->city_ibge_code)->toBe('3550308');
    });

    it('exposes geo snapshot fields in the resource', function () {
        $tenant = Tenant::factory()->create();
        $sp = State::where('uf', 'SP')->first();
        $saoPaulo = City::where('ibge_code', '3550308')->first();

        $response = actingAs($tenant, 'sanctum')->postJson(route('report.farms.store'), [
            'name' => 'Fazenda Geo',
            'state_id' => $sp->id,
            'city_id' => $saoPaulo->id,
        ]);

        $response->assertCreated();
        expect($response->json())
            ->toHaveKey('state_id', $sp->id)
            ->toHaveKey('city_id', $saoPaulo->id)
            ->toHaveKey('state_uf', 'SP')
            ->toHaveKey('state_name', 'São Paulo')
            ->toHaveKey('city_name', 'São Paulo')
            ->toHaveKey('city_ibge_code', '3550308');
    });

    it('rejects when city does not belong to the informed state', function () {
        $tenant = Tenant::factory()->create();
        $sp = State::where('uf', 'SP')->first();
        $rj = State::where('uf', 'RJ')->first();
        $rioCity = City::where('state_id', $rj->id)->first();

        $response = actingAs($tenant, 'sanctum')->postJson(route('report.farms.store'), [
            'name' => 'Sítio Errado',
            'state_id' => $sp->id,
            'city_id' => $rioCity->id,
        ]);

        $response->assertStatus(422);
        expect($response->json('errors'))->toHaveKey('city_id');
    });

    it('rejects creation without state_id and city_id', function () {
        $tenant = Tenant::factory()->create();

        $response = actingAs($tenant, 'sanctum')->postJson(route('report.farms.store'), [
            'name' => 'Sítio Sem Geo',
        ]);

        $response->assertStatus(422);
        expect($response->json('errors'))
            ->toHaveKey('state_id')
            ->toHaveKey('city_id');
    });

    it('rejects when state_id does not exist', function () {
        $tenant = Tenant::factory()->create();
        $saoPaulo = City::where('ibge_code', '3550308')->first();

        $response = actingAs($tenant, 'sanctum')->postJson(route('report.farms.store'), [
            'name' => 'Sítio Inválido',
            'state_id' => 999999,
            'city_id' => $saoPaulo->id,
        ]);

        $response->assertStatus(422);
        expect($response->json('errors'))->toHaveKey('state_id');
    });
});
