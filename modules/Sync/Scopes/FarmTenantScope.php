<?php

namespace Modules\Sync\Scopes;

use Illuminate\Database\Eloquent\{Builder, Model, Relations\BelongsTo, Scope};
use Modules\Tenant\Tenant;

class FarmTenantScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $authenticated = auth()->user();

        if (! $authenticated instanceof Tenant) {
            return;
        }

        $tenantId = auth()->user()?->getAuthIdentifier();

        if (! $tenantId) {
            $builder->whereRaw('1 = 0');
            return;
        }

        $builder->where(function (Builder $builder) use ($tenantId) {
            $builder->whereHas('farmTenants', function (Builder $q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })->orWhere('tenant_id', $tenantId);
        });
    }

}
