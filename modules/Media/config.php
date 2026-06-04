<?php

return [
    'uploads' => [
        'hash' => 'md5',
        'default_path' => 'uploads/' . date('Y/m/d'),
        'visibility' => 'public',
        'expires_at' => 5, // minutes
        'max_kb_file_size' => 20 * 1024, // 20MB
    ],

    'relatable_models' => [
        'reports' => \Modules\Report\Report::class,
        'report_lines' => \Modules\Report\ReportLine::class,
        'farms' => \Modules\Report\Farm::class,
        'tenants' => \Modules\Tenant\Tenant::class,
        'users' => \Modules\User\User::class,
    ],
];
