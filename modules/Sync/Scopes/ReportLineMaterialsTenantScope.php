<?php

namespace Modules\Sync\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Modules\Report\Report;
use Modules\Report\ReportLine;
use Modules\Tenant\Tenant;

class ReportLineMaterialsTenantScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $authenticated = auth()->user();

        if (! $authenticated instanceof Tenant) {
            return;
        }

        $tenantId = (string) (auth()->user()?->getAuthIdentifier() ?? '');

        if ($tenantId === '') {
            $builder->whereRaw('1 = 0');
            return;
        }

        // Use whereIn so MongoDB works (nested whereHas on BelongsTo can be unreliable)
        $reportIds = Report::query()->where('tenant_id', $tenantId)->get()->pluck('_id')->all();
        $reportLineIds = ReportLine::query()->whereIn('report_id', $reportIds)->get()->pluck('_id')->all();
        $builder->whereIn('report_line_id', $reportLineIds);
    }
}
