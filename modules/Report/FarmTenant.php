<?php

namespace Modules\Report;

use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Report\Traits\SynchronizableTrait;
use MongoDB\Laravel\Eloquent\HybridRelations;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;

class FarmTenant extends Model
{
    use HasFactory, HasUuids, SoftDeletes, SynchronizableTrait;

    protected $connection = 'mongodb';
    protected $collection = 'farm_tenants';
    protected $primaryKey = '_id';

    protected $guarded = [];
}
