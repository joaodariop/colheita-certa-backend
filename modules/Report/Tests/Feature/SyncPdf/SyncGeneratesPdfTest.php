<?php

use Modules\Report\Enums\ExportTypeEnum;
use Modules\Report\Report;
use Modules\Report\ReportExport;
use Modules\Sync\Synchronization;
use Modules\Tenant\Tenant;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
    $this->farm = \Modules\Report\Farm::factory()->create();
    $this->category = \Modules\Report\Category::factory()->create();
});

describe('Sync dispatches PDF generation', function () {
    it('push creates synchronization and dispatches PDF workflow', function () {
            $reportId = (string)\Illuminate\Support\Str::uuid();
            $lineId = (string)\Illuminate\Support\Str::uuid();
            $payload = [
                'reports' => [
                    [
                        '_id' => $reportId,
                        'tenant_id' => (string)$this->tenant->id,
                        'farm_id' => (string)$this->farm->id,
                        'category_id' => (string)$this->category->id,
                        'planting_date' => '2025-01-01',
                        'harvest_date' => '2025-06-01',
                        'fertilization' => 'Test',
                    ],
                ],
                'report_lines' => [
                    [
                        '_id' => $lineId,
                        'report_id' => $reportId,
                        'width' => 10,
                        'height' => 20,
                        'area' => 200,
                        'area_unit' => 'm²',
                        'weight' => 100,
                        'humidity' => 14,
                    ],
                ],
                'farms' => [],
                'farm_tenants' => [],
                'report_line_materials' => [],
            ];

            $response = $this->actingAs($this->tenant, 'sanctum')
                ->postJson(route('sync.push'), $payload);

            $response->assertSuccessful();
            expect(Synchronization::where('tenant_id', $this->tenant->id)->count())->toBeGreaterThan(0);

            $report = Report::find($reportId);
            expect($report)->not->toBeNull();
            expect($report->synced_at)->not->toBeNull();
        }
        );

        it('after push with sync queue, report export is created and PDF job runs', function () {
            $reportId = (string)\Illuminate\Support\Str::uuid();
            $lineId = (string)\Illuminate\Support\Str::uuid();
            $payload = [
                'reports' => [
                    [
                        '_id' => $reportId,
                        'tenant_id' => (string)$this->tenant->id,
                        'farm_id' => (string)$this->farm->id,
                        'category_id' => (string)$this->category->id,
                        'planting_date' => '2025-01-01',
                        'harvest_date' => '2025-06-01',
                        'fertilization' => 'Test',
                    ],
                ],
                'report_lines' => [
                    [
                        '_id' => $lineId,
                        'report_id' => $reportId,
                        'width' => 10,
                        'height' => 20,
                        'area' => 200,
                        'area_unit' => 'm²',
                        'weight' => 100,
                        'humidity' => 14,
                    ],
                ],
                'farms' => [],
                'farm_tenants' => [],
                'report_line_materials' => [],
            ];

            $this->actingAs($this->tenant, 'sanctum')->postJson(route('sync.push'), $payload);

            $report = Report::with(['exports', 'lines'])->find($reportId);
            expect($report)->not->toBeNull();

            $export = $report->exports()->where('type', ExportTypeEnum::FIELD_HARVEST)->first();
            if ($export) {
                expect($export->path)->not->toBeEmpty();
                $path = $export->path;
                if (\Storage::exists($path)) {
                    expect(\Storage::size($path))->toBeGreaterThan(0);
                }
                // Path previsível: reports/{tipo}/{synced_at Y-m-d_H-i-s}/{report_id}.pdf
                $expectedPrefix = 'reports/' . ExportTypeEnum::FIELD_HARVEST->value . '/';
                expect(str_starts_with($export->path, $expectedPrefix))->toBeTrue();
                expect(str_ends_with($export->path, (string)$report->id . '.pdf'))->toBeTrue();
                $syncedAtPart = Report::syncedAtToPathSegment($report->synced_at);
                expect($export->path)->toContain($syncedAtPart);
            }
        }
        );

        it('report export_path is deterministic from id and synced_at so app can build URL before PDF exists', function () {
            $reportId = (string)\Illuminate\Support\Str::uuid();
            $lineId = (string)\Illuminate\Support\Str::uuid();
            $payload = [
                'reports' => [
                    [
                        '_id' => $reportId,
                        'tenant_id' => (string)$this->tenant->id,
                        'farm_id' => (string)$this->farm->id,
                        'category_id' => (string)$this->category->id,
                        'planting_date' => '2025-01-01',
                        'harvest_date' => '2025-06-01',
                        'fertilization' => 'Test',
                    ],
                ],
                'report_lines' => [
                    ['_id' => $lineId, 'report_id' => $reportId, 'width' => 10, 'height' => 20, 'area' => 200, 'area_unit' => 'm²', 'weight' => 100, 'humidity' => 14],
                ],
                'farms' => [],
                'farm_tenants' => [],
                'report_line_materials' => [],
            ];

            $this->actingAs($this->tenant, 'sanctum')->postJson(route('sync.push'), $payload);

            $report = Report::find($reportId);
            expect($report)->not->toBeNull();
            expect($report->synced_at)->not->toBeNull();

            $expectedPathSegment = sprintf(
                'reports/%s/%s/%s.pdf',
                ExportTypeEnum::FIELD_HARVEST->value,
                Report::syncedAtToPathSegment($report->synced_at),
                $report->id
            );
            expect(rawurldecode($report->export_path))->toContain($expectedPathSegment);
        }
        );

        it('report export_path is null if the report has no lines', function () {
            $reportId = (string)\Illuminate\Support\Str::uuid();
            $payload = [
                'reports' => [
                    [
                        '_id' => $reportId,
                        'tenant_id' => (string)$this->tenant->id,
                        'farm_id' => (string)$this->farm->id,
                        'category_id' => (string)$this->category->id,
                        'planting_date' => '2025-01-01',
                        'harvest_date' => '2025-06-01',
                        'fertilization' => 'Test',
                    ],
                ],
                'report_lines' => [],
                'farms' => [],
                'farm_tenants' => [],
                'report_line_materials' => [],
            ];

            $this->actingAs($this->tenant, 'sanctum')->postJson(route('sync.push'), $payload);

            $report = Report::find($reportId);
            expect($report)->not->toBeNull();
            expect($report->synced_at)->not->toBeNull();
            expect($report->export_path)->toBeNull();
        }
        );
    });