<?php

namespace Modules\Report\Infrastructure\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Report\Enums\ExportTypeEnum;
use Modules\Report\Enums\ReportExportStatusEnum;
use Modules\Report\Report;
use Modules\Shared\Exceptions\NotFoundException;
use Modules\Tenant\Tenant;

/**
 * Authenticated PDF download for reports. Covers BOTH field_harvest and
 * technical_visit export types. Scoped to tenant (owner) and its members
 * (parent_tenant_id) so corporate hierarchies can read shared reports.
 */
class ReportPdfDownloadController extends Controller
{
    public function __invoke(Request $request, string $reportId, ?string $type = null)
    {
        $type = $type ?? ExportTypeEnum::FIELD_HARVEST->value;
        $exportType = ExportTypeEnum::tryFrom($type);

        if ($exportType === null) {
            abort(422, 'Invalid export type.');
        }

        $user = $request->user();
        if (!$user instanceof Tenant) {
            abort(401, 'Unauthenticated');
        }

        $report = Report::query()
            ->with(['exports.status', 'tenant'])
            ->find($reportId);

        if ($report === null) {
            throw new NotFoundException('Report not found');
        }

        if (!$this->tenantCanAccessReport($user, $report)) {
            abort(403, 'Forbidden: not your report.');
        }

        $export = $report->exports->firstWhere('type', $exportType);

        if ($export === null) {
            return response()->json([
                'message' => 'Export not generated yet.',
                'type' => $type,
                'hint' => 'Os PDFs são gerados após o sync via ProcessReportPdfExportJob.',
            ], 404);
        }

        $latestStatus = $export->status?->status;
        if ($latestStatus !== ReportExportStatusEnum::GENERATED) {
            return response()->json([
                'message' => 'Export not ready.',
                'status' => $latestStatus?->value,
            ], 409);
        }

        $path = $export->getAttribute('path');
        $disk = config('filesystems.default');

        if (empty($path) || !Storage::disk($disk)->exists($path)) {
            return response()->json([
                'message' => 'PDF file missing on storage.',
                'path' => $path,
            ], 410);
        }

        $filename = sprintf('colheita-certa-%s-%s.pdf', $type, $reportId);

        return response()->streamDownload(function () use ($disk, $path) {
            $stream = Storage::disk($disk)->readStream($path);
            fpassthru($stream);
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function tenantCanAccessReport(Tenant $user, Report $report): bool
    {
        $reportTenantId = $report->getAttribute('tenant_id');

        if ($reportTenantId === $user->id) {
            return true;
        }

        $user->loadMissing('parent');
        if ($user->parent_tenant_id === $reportTenantId) {
            return true;
        }

        if ($user->isCorporateOwner()) {
            $memberIds = $user->members()->pluck('id')->all();
            if (in_array($reportTenantId, $memberIds, true)) {
                return true;
            }
        }

        return false;
    }
}
