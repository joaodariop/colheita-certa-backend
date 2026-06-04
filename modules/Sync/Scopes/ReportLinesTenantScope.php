<?php

namespace Modules\Sync\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class ReportLinesTenantScope implements Scope
{

    public function apply(Builder $builder, Model $model)
    {
        $authenticated = auth()->user();

        if (!$authenticated) {
            return;
        }

        $tenantId = auth()->user()?->getAuthIdentifier();

        if (!$tenantId) {
            $builder->whereRaw('1 = 0');
            return;
        }

        $builder->whereHas(
            'report',
            fn(Builder $query) => $query->where('tenant_id', $tenantId)
        );
    }
}
