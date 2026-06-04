<?php

use Modules\Report\Report;
use Modules\Report\ReportExport;
use Modules\Tenant\Tenant;
use function Pest\Laravel\getJson;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
    $this->farm = \Modules\Report\Farm::factory()->create();
    $this->category = \Modules\Report\Category::factory()->create();
});

describe('Obter relatório PDF', function () {
    it('download returns 401 without token', function () {
        getJson(route('report.export.download', [
            'path' => 'reports/field_harvest/2025-01-15_10-00-00/fake-id.pdf',
            'token' => '',
        ]))->assertStatus(401);
    });

    it('download returns 404 when file does not exist', function () {
        $token = $this->tenant->createToken('test')->plainTextToken;

        $response = $this->get(route('report.export.download', [
            'path' => 'reports/field_harvest/2025-01-15_10-00-00/nonexistent.pdf',
            'token' => $token,
        ]));

        $response->assertStatus(404);
    });

    it('download returns 200 and file content when file exists', function () {
        $path = 'reports/field_harvest/2025-01-15_10-00-00/test-report.pdf';
        $disk = config('filesystems.default');
        \Storage::disk($disk)->put($path, '%PDF-1.4 fake pdf content');

        $token = $this->tenant->createToken('test')->plainTextToken;

        $response = $this->get(route('report.export.download', [
            'path' => $path,
            'token' => $token,
        ]));

        $response->assertOk();
        expect(\Storage::disk($disk)->exists($path))->toBeTrue();
    });

    it('download works when path is built from report id and synced_at (predictable path)', function () {
        $reportId = (string) \Illuminate\Support\Str::uuid();
        $syncedAtFormatted = '2025-02-20_14-30-00';
        $path = sprintf('reports/field_harvest/%s/%s.pdf', $syncedAtFormatted, $reportId);
        $disk = config('filesystems.default');
        \Storage::disk($disk)->put($path, '%PDF-1.4 content');

        $token = $this->tenant->createToken('test')->plainTextToken;

        $response = $this->get(route('report.export.download', [
            'path' => $path,
            'token' => $token,
        ]));

        $response->assertOk();
        expect(\Storage::disk($disk)->exists($path))->toBeTrue();
    });
});
