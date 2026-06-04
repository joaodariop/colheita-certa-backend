<?php

namespace Modules\Permission\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Thin wrapper around `php artisan rbac:install --target=super-admin`.
 * See PermissionSeeder for the rationale.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('rbac:install', [
            '--target' => 'super-admin',
            '--force' => true,
        ]);
    }
}
