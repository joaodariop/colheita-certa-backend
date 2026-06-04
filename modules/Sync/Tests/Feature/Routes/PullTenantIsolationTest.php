<?php

namespace Modules\Sync\Tests\Feature\Routes;

use Modules\Report\Farm;
use Modules\Report\FarmTenant;
use Modules\Report\Report;
use Modules\Report\ReportLine;
use Modules\Report\ReportLineMaterial;
use Modules\Tenant\Tenant;
use function Pest\Laravel\getJson;

beforeEach(function () {
    if (getenv('SKIP_REPORT_MODULE') === '1') {
        $this->markTestSkipped('Sync requires Report module (MongoDB).');
    }
    $this->tenantA = Tenant::factory()->create();
    $this->tenantB = Tenant::factory()->create();
    \Modules\Report\Farm::factory()->create();
    \Modules\Report\Category::factory()->create();
});

describe('Pull tenant isolation: collections with tenant_id must return only authenticated tenant data', function () {
    it('returns only farm_tenants where tenant_id equals authenticated tenant', function () {
        $farm = Farm::factory()->create();
        FarmTenant::query()->forceDelete();
        FarmTenant::create([
            'farm_id' => $farm->id,
            'tenant_id' => (string) $this->tenantA->id,
        ]);
        FarmTenant::create([
            'farm_id' => $farm->id,
            'tenant_id' => (string) $this->tenantB->id,
        ]);

        $response = $this->actingAs($this->tenantA, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query(['models' => ['farm_tenants']]));

        $response->assertOk();
        $farmTenants = $response->json('data.farm_tenants') ?? [];
        expect($farmTenants)->not->toBeEmpty();
        foreach ($farmTenants as $ft) {
            expect($ft['tenant_id'])->toBe((string) $this->tenantA->id);
        }
        $tenantBIds = array_filter($farmTenants, fn ($ft) => ($ft['tenant_id'] ?? '') === (string) $this->tenantB->id);
        expect($tenantBIds)->toHaveCount(0);
    });

    it('returns only reports where tenant_id equals authenticated tenant', function () {
        Report::query()->delete();
        $this->tenantA->reports()->saveMany(Report::factory()->count(2)->make());
        $this->tenantB->reports()->saveMany(Report::factory()->count(3)->make());

        $response = $this->actingAs($this->tenantA, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query(['models' => ['reports']]));

        $response->assertOk();
        $reports = $response->json('data.reports') ?? [];
        expect($reports)->toHaveCount(2);
        foreach ($reports as $report) {
            expect($report['tenant_id'] ?? null)->toBe((string) $this->tenantA->id);
        }
    });

    it('returns only report_lines whose report belongs to authenticated tenant', function () {
        Report::query()->delete();
        ReportLine::query()->delete();
        $reportA = $this->tenantA->reports()->save(Report::factory()->make());
        $reportB = $this->tenantB->reports()->save(Report::factory()->make());
        $reportA->lines()->saveMany(ReportLine::factory()->count(2)->make());
        $reportB->lines()->saveMany(ReportLine::factory()->count(3)->make());

        $response = $this->actingAs($this->tenantA, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query(['models' => ['report_lines']]));

        $response->assertOk();
        $reportLines = $response->json('data.report_lines') ?? [];
        expect($reportLines)->toHaveCount(2);
        foreach ($reportLines as $line) {
            $report = $line['report'] ?? null;
            expect($report)->not->toBeNull();
            expect($report['tenant_id'] ?? null)->toBe((string) $this->tenantA->id);
        }
    });

    it('returns only farms that authenticated tenant has access to (via farm_tenants)', function () {
        $farmA = Farm::factory()->create(['name' => 'Farm A']);
        $farmB = Farm::factory()->create(['name' => 'Farm B']);
        FarmTenant::query()->forceDelete();
        FarmTenant::create(['farm_id' => $farmA->id, 'tenant_id' => (string) $this->tenantA->id]);
        FarmTenant::create(['farm_id' => $farmB->id, 'tenant_id' => (string) $this->tenantB->id]);

        $response = $this->actingAs($this->tenantA, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query(['models' => ['farms']]));

        $response->assertOk();
        $farms = $response->json('data.farms') ?? [];
        $farmIds = array_column($farms, '_id');
        expect($farmIds)->toContain((string) $farmA->id);
        expect($farmIds)->not->toContain((string) $farmB->id);
    });

    it('returns only report_line_materials whose report belongs to authenticated tenant', function () {
        Report::query()->forceDelete();
        ReportLine::query()->forceDelete();
        ReportLineMaterial::query()->forceDelete();
        \Modules\Report\Supplier::first() ?? \Modules\Report\Supplier::factory()->create();
        $material = \Modules\Report\Material::first() ?? \Modules\Report\Material::factory()->create();
        $reportA = $this->tenantA->reports()->save(Report::factory()->make());
        $reportB = $this->tenantB->reports()->save(Report::factory()->make());
        $lineA = $reportA->lines()->save(ReportLine::factory()->make());
        $lineB = $reportB->lines()->save(ReportLine::factory()->make());
        // Create pivots explicitly (BelongsToMany attach may not persist to MongoDB pivot collection in tests)
        ReportLineMaterial::create([
            'report_line_id' => $lineA->id,
            'material_id' => $material->id,
        ]);
        ReportLineMaterial::create([
            'report_line_id' => $lineB->id,
            'material_id' => $material->id,
        ]);

        $response = $this->actingAs($this->tenantA, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query(['models' => ['report_line_materials']]));

        $response->assertOk();
        $items = $response->json('data.report_line_materials') ?? [];
        expect($items)->toHaveCount(1);
        $report = $items[0]['report'] ?? null;
        if ($report !== null) {
            expect($report['tenant_id'] ?? null)->toBe((string) $this->tenantA->id);
        }
    });

    it('pull with all tenant-scoped models returns no record with different tenant_id', function () {
        $farm = Farm::factory()->create();
        FarmTenant::query()->forceDelete();
        FarmTenant::create(['farm_id' => $farm->id, 'tenant_id' => (string) $this->tenantA->id]);
        FarmTenant::create(['farm_id' => $farm->id, 'tenant_id' => (string) $this->tenantB->id]);

        Report::query()->delete();
        $this->tenantA->reports()->saveMany(Report::factory()->count(1)->make());
        $this->tenantB->reports()->saveMany(Report::factory()->count(1)->make());

        $response = $this->actingAs($this->tenantA, 'sanctum')
            ->getJson(route('sync.pull') . '?' . http_build_query([
                'models' => ['reports', 'farm_tenants', 'farms', 'report_lines', 'report_line_materials'],
            ]));

        $response->assertOk();
        $data = $response->json('data') ?? [];
        $tenantAId = (string) $this->tenantA->id;
        $tenantBId = (string) $this->tenantB->id;

        foreach ($data['reports'] ?? [] as $report) {
            expect($report['tenant_id'] ?? null)->toBe($tenantAId);
        }
        foreach ($data['farm_tenants'] ?? [] as $ft) {
            expect($ft['tenant_id'] ?? null)->toBe($tenantAId);
        }
        foreach ($data['report_lines'] ?? [] as $line) {
            $report = $line['report'] ?? null;
            if ($report !== null && isset($report['tenant_id'])) {
                expect($report['tenant_id'])->toBe($tenantAId);
            }
        }
        foreach ($data['report_line_materials'] ?? [] as $rlm) {
            $report = $rlm['report'] ?? null;
            if ($report !== null && isset($report['tenant_id'])) {
                expect($report['tenant_id'])->toBe($tenantAId);
            }
        }

        $allFarmTenants = $data['farm_tenants'] ?? [];
        $otherTenantFarmTenants = array_filter($allFarmTenants, fn ($ft) => ($ft['tenant_id'] ?? '') === $tenantBId);
        expect($otherTenantFarmTenants)->toHaveCount(0);

        $allReports = $data['reports'] ?? [];
        $otherTenantReports = array_filter($allReports, fn ($r) => ($r['tenant_id'] ?? '') === $tenantBId);
        expect($otherTenantReports)->toHaveCount(0);
    });
});
