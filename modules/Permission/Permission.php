<?php

namespace Modules\Permission;

use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    public function scopeDescription(Builder $query, string $search): Builder
    {
        return $query->where('description', 'like', "%$search%");
    }
}
