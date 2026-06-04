<?php

use Modules\Report\Enums\AreaUnitEnum;
use Modules\Report\{Category, Farm, Material, Report, ReportLine, Supplier};
use Modules\Tenant\Tenant;
use function Pest\Laravel\{actingAs, getJson, postJson, putJson};

beforeEach(function () {
    Tenant::factory()->create();
    Farm::factory()->create();
    Category::factory()->create();
    Supplier::factory()->create();
    Material::factory()->create();
});

describe('List Report Lines', function () {
    it('can list report lines', function () {
        $tenant = Tenant::factory()->create();

        $attributes = Report::factory()->make()->toArray();
        $attributes['tenant_id'] = $tenant->id;

        $report = Report::create($attributes);
        $report->lines()->createMany(ReportLine::factory()->count(5)->make()->toArray());

        actingAs($tenant, 'sanctum')
            ->getJson(route('reports.lines.index', $report->id))
            ->assertOk()
            ->assertJsonCount(5, 'data');
    });

    it('can list only report lines from the authenticated tenant', function () {
        $tenant = Tenant::factory()->create();
        $attributes = Report::factory()->make()->toArray();
        $attributes['tenant_id'] = $tenant->id;

        $report = Report::create($attributes);
        $report->lines()->createMany(ReportLine::factory()->count(5)->make()->toArray());

        $otherTenant = Tenant::factory()->create();
        $otherAttributes = Report::factory()->make()->toArray();
        $otherAttributes['tenant_id'] = $otherTenant->id;

        $otherReport = Report::create($otherAttributes);
        $otherReport->lines()->createMany(ReportLine::factory()->count(5)->make()->toArray());

        actingAs($tenant, 'sanctum')
            ->getJson(route('reports.lines.index', $report->id))
            ->assertOk()
            ->assertJsonCount(5, 'data');
    });

    it('cant list report lines if not authenticated', function () {
        $report = Report::factory()->create();
        $report->save();
        $report->lines()->createMany(ReportLine::factory()->count(5)->make()->toArray());

        getJson(route('reports.lines.index', $report->id))
            ->assertUnauthorized();
    });

    it('can paginate report lines', function (int $perPage, int $page) {
        $tenant = Tenant::factory()->create();
        $attributes = Report::factory()->make()->toArray();
        $attributes['tenant_id'] = $tenant->id;

        $report = Report::create($attributes);
        $report->lines()->createMany(ReportLine::factory()->count(30)->make()->toArray());

        actingAs($tenant, 'sanctum')
            ->getJson(route('reports.lines.index', $report) . "?per_page=$perPage&page=$page")
            ->assertOk()
            ->assertJsonCount($perPage, 'data')
            ->assertJsonPath('meta.current_page', $page)
            ->assertJsonPath('meta.per_page', $perPage)
            ->assertJsonPath('meta.total', 30);
    })->with([
        [15, 1],
        [10, 2],
        [5, 3],
    ]);
});

describe('Show Report Line', function () {
    it('can show a report line when authenticated', function () {
        $tenant = Tenant::factory()->create();
        $attributes = Report::factory()->make()->toArray();
        $attributes['tenant_id'] = $tenant->id;
        $report = Report::create($attributes);
        $line = $report->lines()->save(ReportLine::factory()->make());

        actingAs($tenant, 'sanctum')
            ->getJson(route('lines.show', $line->id))
            ->assertOk()
            ->assertJsonFragment(['_id' => $line->id]);
    });

    it('cant show a report line if not authenticated', function () {
        $report = Report::factory()->create();
        $line = $report->lines()->save(ReportLine::factory()->make());

        getJson(route('lines.show', $line->id))
            ->assertUnauthorized();
    });

    it('returns 404 for non-existent line', function () {
        $tenant = Tenant::factory()->create();
        $fakeId = '00000000-0000-0000-0000-000000000000';

        actingAs($tenant, 'sanctum')
            ->getJson(route('lines.show', $fakeId))
            ->assertNotFound();
    });
});

describe('Create Report Line', function () {
    it('can create a report line when authenticated', function () {
        $tenant = Tenant::factory()->create();
        $attributes = Report::factory()->make()->toArray();
        $attributes['tenant_id'] = $tenant->id;
        $report = Report::create($attributes);
        $material = Material::first();

        $payload = [
            'material_ids' => [$material->id],
            'width' => 10.5,
            'height' => 20.0,
            'area' => 210,
            'area_unit' => AreaUnitEnum::SQUARE_METER->value,
            'weight' => 150.0,
            'humidity' => 14.0,
        ];

        actingAs($tenant, 'sanctum')
            ->postJson(route('reports.lines.store', $report->id), $payload)
            ->assertCreated()
            ->assertJsonFragment(['width' => 10.5]);
    });

    it('cant create a report line if not authenticated', function () {
        $report = Report::factory()->create();
        $material = Material::first();

        postJson(route('reports.lines.store', $report->id), [
            'material_ids' => [$material->id],
            'width' => 10,
            'height' => 20,
            'area' => 200,
            'area_unit' => AreaUnitEnum::SQUARE_METER->value,
            'weight' => 100,
            'humidity' => 14,
        ])
            ->assertUnauthorized();
    });

    it('validates required fields', function () {
        $tenant = Tenant::factory()->create();
        $attributes = Report::factory()->make()->toArray();
        $attributes['tenant_id'] = $tenant->id;
        $report = Report::create($attributes);

        actingAs($tenant, 'sanctum')
            ->postJson(route('reports.lines.store', $report->id), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['material_ids', 'area_unit']);
    });
});

describe('Update Report Line', function () {
    it('can update a report line when authenticated', function () {
        $tenant = Tenant::factory()->create();
        $attributes = Report::factory()->make()->toArray();
        $attributes['tenant_id'] = $tenant->id;
        $report = Report::create($attributes);
        $line = $report->lines()->save(ReportLine::factory()->make());
        $material = Material::first();

        $payload = [
            'material_ids' => [$material->id],
            'width' => 15.0,
            'height' => 25.0,
            'area' => 375,
            'area_unit' => AreaUnitEnum::HECTARE->value,
            'weight' => 200.0,
            'humidity' => 13.0,
        ];

        actingAs($tenant, 'sanctum')
            ->putJson(route('lines.update', $line->id), $payload)
            ->assertOk()
            ->assertJsonFragment(['width' => 15.0]);
    });

    it('cant update a report line if not authenticated', function () {
        $report = Report::factory()->create();
        $line = $report->lines()->save(ReportLine::factory()->make());

        putJson(route('lines.update', $line->id), ['width' => 99])
            ->assertUnauthorized();
    });

    it('returns 404 for non-existent line', function () {
        $tenant = Tenant::factory()->create();
        $fakeId = '00000000-0000-0000-0000-000000000000';
        $material = Material::first();

        actingAs($tenant, 'sanctum')
            ->putJson(route('lines.update', $fakeId), [
                'material_ids' => [$material->id],
                'width' => 10,
                'height' => 20,
                'area' => 200,
                'area_unit' => AreaUnitEnum::SQUARE_METER->value,
                'weight' => 100,
                'humidity' => 14,
            ])
            ->assertNotFound();
    });
});
