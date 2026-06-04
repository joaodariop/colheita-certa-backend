<?php

require_once __DIR__ . '/Helpers.php';

use Modules\Report\Farm;
use Modules\Tenant\Tenant;
use Illuminate\Support\Str;

/**
 * Regressão de produção: o app NÃO consegue persistir farms/reports.
 *
 * Sintoma (logs + prod): tenant com 0 farms/0 reports, push retorna 200 sem
 * erro, e o upload de imagens falha em 422 ("o ID não existe no modelo")
 * porque o pai nunca foi gravado.
 *
 * Causa: o app (sync.ts) envia o corpo como ARRAY de objetos de uma chave —
 *   Object.entries(tablesData).map(([t, rows]) => ({ [t]: rows }))
 *   => [ {"farms":[...]}, {"reports":[...]} ]
 * mas o backend faz `$request->only(config('sync.push'))`, que procura as
 * chaves no TOP-LEVEL. Num array indexado as chaves são 0,1,2… → only()
 * retorna [] → o loop não itera → nada é persistido (mas a Synchronization
 * é criada, devolvendo 200).
 *
 * Os testes existentes passam porque enviam o shape OBJETO {farms:…,reports:…}.
 */
beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
});

describe('Push payload shape — paridade app ↔ backend', function () {

    it('persiste farm enviado no shape REAL do app (array de objetos single-key)', function () {
        $farmId = (string) Str::uuid();

        $payload = [
            ['farms' => [[
                '_id'        => $farmId,
                'name'       => 'Fazenda do App',
                'owner'      => 'Sergio',
                'technician' => 'Tecnico',
            ]]],
        ];

        $response = $this->actingAs($this->tenant, 'sanctum')->postJson(route('sync.push'), $payload);
        $response->assertOk();

        expect(Farm::where('_id', $farmId)->exists())->toBeTrue();
    });

    it('persiste farm enviado no shape OBJETO (controle — já coberto pelos testes atuais)', function () {
        $farmId = (string) Str::uuid();

        $payload = [
            'farms' => [[
                '_id'        => $farmId,
                'name'       => 'Fazenda Objeto',
                'owner'      => 'Sergio',
                'technician' => 'Tecnico',
            ]],
        ];

        $response = $this->actingAs($this->tenant, 'sanctum')->postJson(route('sync.push'), $payload);
        $response->assertOk();

        expect(Farm::where('_id', $farmId)->exists())->toBeTrue();
    });

    it('rejeita chave desconhecida mesmo vinda no shape array do app', function () {
        $payload = [
            ['farms' => []],
            ['entidade_invalida' => []],
        ];

        $response = $this->actingAs($this->tenant, 'sanctum')->postJson(route('sync.push'), $payload);

        $response->assertUnprocessable();
    });
});
