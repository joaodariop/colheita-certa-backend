<?php

namespace Modules\Report\Traits;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Builder;

trait SynchronizableTrait
{
    protected function initializeSynchronizableTrait()
    {
        $this->mergeCasts([
            'synced_at' => 'datetime',
        ]);
    }

    public function scopeSyncedAt(Builder $query, $value): Builder
    {
        $date = Carbon::parse($value ?? now()->subDay()->startOfDay())->toDateString();
        return $query->where('synced_at', '>=' , $date);
    }
}
