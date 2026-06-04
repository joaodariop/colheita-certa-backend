<?php

namespace Modules\Sync\Scopes;

use Illuminate\Database\Eloquent\{Builder, Model, Relations\BelongsTo, Scope};

class LimitPullScope implements Scope
{

    public function apply(Builder $builder, Model $model)
    {
        $builder
            ->orderBy('created_at', 'desc')
            ->limit(config('sync.default_limit', 20));
    }
}
