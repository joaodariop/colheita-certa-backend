<?php

return [

    'models' => [
        'suppliers' => \Modules\Report\Supplier::class,
        'categories' => \Modules\Report\Category::class,
        'materials' => \Modules\Report\Material::class,
        'reports' => \Modules\Report\Report::class,
        'report_lines' => \Modules\Report\ReportLine::class,
        'farms' => \Modules\Report\Farm::class,
        'farm_tenants' => \Modules\Report\FarmTenant::class,
        'report_line_materials' => \Modules\Report\ReportLineMaterial::class,
        'states' => \Modules\Geo\State::class,
        'cities' => \Modules\Geo\City::class,
    ],

    'pull' => [
        'suppliers',
        'categories',
        'materials',
        'reports',
        'report_lines',
        'farms',
        'farm_tenants',
        'report_line_materials',
        'states',
        'cities',
    ],

    'push' => [
        'reports',
        'report_lines',
        'farms',
        'farm_tenants',
        'report_line_materials',
    ],

    'webhook_url' => env('SYNC_WEBHOOK_URL', 'http://host.docker.internal/webhook'),

    'scopes' => [
        'pull' => [
            'suppliers' => [],
            'categories' => [],
            'materials' => [
                ['scope' => \Modules\Sync\Scopes\LimitPullScope::class, 'key' => 'limit'],
//                ['scope' => \Modules\Sync\Scopes\ReportMaterialsScope::class, 'key' => 'tenant'],
            ],
            'reports' => [
                ['scope' => \Modules\Tenant\Scopes\TenantScope::class, 'key' => 'tenant']
            ],
            'report_lines' => [
                // ['scope' => \Modules\Sync\Scopes\ReportLinesTenantScope::class, 'key' => 'tenant'],
            ],
            'report_line_materials' => [
                ['scope' => \Modules\Sync\Scopes\ReportLineMaterialsTenantScope::class, 'key' => 'tenant'],
            ],
            'farms' => [
//                ['scope' => \Modules\Tenant\Scopes\TenantScope::class, 'key' => 'tenant'],
                ['scope' => \Modules\Sync\Scopes\FarmTenantScope::class, 'key' => 'tenant'],
            ],
            'farm_tenants' => [
                ['scope' => \Modules\Tenant\Scopes\TenantScope::class, 'key' => 'tenant']
            ],
            'states' => [],
            'cities' => [],
        ],
        'push' => [
            'reports' => [],
            'report_lines' => [],
            'farms' => [],
            'farm_tenants' => [],
        ],
    ],
    'default_limit' => 50,
];
