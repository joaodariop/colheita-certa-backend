<?php

namespace Modules\Report\Infrastructure\Http\Controllers;


use Illuminate\Routing\Controller;
use MongoDB\Driver\Exception\BulkWriteException;
use Modules\Report\Farm;
use Modules\Report\Infrastructure\Http\Requests\AttachFarmTenantsRequest;
use Modules\Report\Infrastructure\Http\Resources\FarmResource;
use Modules\Tenant\Scopes\TenantScope;

class AttachFarmTenantsController extends Controller
{
    public function __invoke(AttachFarmTenantsRequest $request)
    {
        $tenantId = (string) auth()->user()->getAuthIdentifier();
        $farmIds = $request->validated('farms_id', []);
        $farms = Farm::query()
            ->whereIn('id', $farmIds)
            ->withoutGlobalScopes([TenantScope::class])
            ->get();

        foreach ($farms as $farm) {
            $exists = $farm->farmTenants()->where('tenant_id', $tenantId)->exists();
            if (!$exists) {
                try {
                    $farm->farmTenants()->create([
                        'farm_id' => $farm->id,
                        'tenant_id' => $tenantId,
                    ]);
                } catch (BulkWriteException $e) {
                    if (!str_contains($e->getMessage(), 'E11000')) {
                        throw $e;
                    }
                    // Duplicate key: link already exists (e.g. type mismatch in exists() check)
                }
            }
        }

        return FarmResource::collection($farms)->response()->setStatusCode(201);
    }

}
