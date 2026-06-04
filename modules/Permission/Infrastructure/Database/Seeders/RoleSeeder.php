<?php

namespace Modules\Permission\Infrastructure\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Thin wrapper around `php artisan rbac:install --target=roles`.
 * See PermissionSeeder for the rationale.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('rbac:install', [
            '--target' => 'roles',
            '--force' => true,
        ]);
    }
}
