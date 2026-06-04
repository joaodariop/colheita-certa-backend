<?php

namespace Modules\Permission\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Thin wrapper around `php artisan rbac:install --target=permissions`.
 *
 * Installation logic lives in InstallRbacCommand so it can be invoked manually
 * in production (where seeders don't run). This seeder is the convenience
 * entrypoint for local dev, staging, tests and migrations of seed.
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('rbac:install', [
            '--target' => 'permissions',
            '--force' => true,
        ]);
    }
}
