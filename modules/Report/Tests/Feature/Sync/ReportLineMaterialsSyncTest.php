<?php

require_once __DIR__ . '/Helpers.php';

use Modules\Report\Material;
use Modules\Report\ReportLine;
use Modules\Tenant\Tenant;
use Illuminate\Support\Str;

/**
 * Reproduz o cenário do app: o sync envia `report_line_materials` como uma
 * COLLECTION separada (documentos {report_line_id, material_id}), enquanto a
 * relação ReportLine::materials() é um belongsToMany do mongodb/laravel-mongodb,
 * que (via attach na API admin) grava os IDs num ARRAY EMBUTIDO no documento.
 *
 * Sintoma de produção: relatório sincronizado mostra `materials: []` /
 * "Sem materiais" no admin, apesar de o usuário ter vinculado materiais.
 */
beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
    $this->material = Material::factory()->create();
});

it('expõe materials após sync (report_line_materials como collection separada)', function () {
    $reportId = (string) Str::uuid();
    $lineId   = (string) Str::uuid();
    $rlmId    = (string) Str::uuid();

    $payload = [
        ['reports' => [[
            '_id'           => $reportId,
            'farm_id'       => (string) Str::uuid(),
            'category_id'   => (string) Str::uuid(),
            'planting_date' => '2026-05-01',
            'harvest_date'  => '2026-06-03',
            'fertilization' => 'Adubacao',
        ]]],
        ['report_lines' => [[
            '_id'       => $lineId,
            'report_id' => $reportId,
            'area'      => 10,
            'area_unit' => 'ha',
            'weight'    => 800,
            'humidity'  => 14,
        ]]],
        ['report_line_materials' => [[
            '_id'            => $rlmId,
            'report_line_id' => $lineId,
            'material_id'    => (string) $this->material->id,
        ]]],
    ];

    $this->actingAs($this->tenant, 'sanctum')->postJson(route('sync.push'), $payload)->assertOk();

    $line = ReportLine::find($lineId);
    expect($line)->not->toBeNull();
    expect($line->materials->pluck('_id')->map(fn($id) => (string) $id)->all())
        ->toContain((string) $this->material->id);
});
