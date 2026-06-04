<?php

namespace Modules\Permission\Infrastructure\Console\Commands;

use Illuminate\Console\Command;
use Modules\Permission\Role;
use Modules\User\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Installs or refreshes the RBAC catalog (permissions + intermediary roles +
 * super-admin role with full grant + super-admin user assignment).
 *
 * Idempotent: re-running with the same data is a no-op (firstOrCreate +
 * syncPermissions).
 *
 * Production usage (seeders are NOT executable in production):
 *   php artisan rbac:install --target=all --force
 *
 * Granular targets:
 *   php artisan rbac:install --target=permissions  --force
 *   php artisan rbac:install --target=roles        --force   (intermediary: support/analyst/finance)
 *   php artisan rbac:install --target=super-admin  --force
 */
class InstallRbacCommand extends Command
{
    protected $signature = 'rbac:install
                            {--target=all : Which RBAC layer to install (permissions|roles|super-admin|all)}
                            {--force : Skip confirmation prompt in production}';

    protected $description = 'Install or refresh the RBAC catalog (permissions + roles + super-admin) idempotently.';

    private const GUARD = 'web';

    private const ENTITIES_WITH_CRUD = [
        'blog', 'faq', 'script',
        'user', 'tenant', 'audit',
        'plan', 'payment',
        'report',
        'insight', 'view',
    ];

    private const CRUD_ACTIONS = ['read', 'write', 'delete'];

    private const STANDALONE_PERMISSIONS = ['permission'];

    private const INTERMEDIARY_ROLE_MATRIX = [
        'support' => [
            'tenant.read', 'user.read', 'report.read',
            'plan.read', 'payment.read', 'audit.read',
        ],
        'analyst' => [
            'tenant.read', 'report.read', 'plan.read',
            'view.read', 'view.write', 'view.delete',
            'insight.read',
        ],
        'finance' => [
            'payment.read', 'payment.write',
            'plan.read', 'plan.write',
            'tenant.read', 'insight.read',
        ],
    ];

    public function handle(): int
    {
        $target = $this->option('target');
        $allowed = ['permissions', 'roles', 'super-admin', 'all'];

        if (!in_array($target, $allowed, true)) {
            $this->error("Invalid --target: {$target}. Allowed: " . implode(', ', $allowed) . '.');
            return Command::FAILURE;
        }

        if (!$this->option('force') && app()->environment('production')) {
            if (!$this->confirm("Run rbac:install in production for target='{$target}'?")) {
                $this->warn('Aborted.');
                return Command::FAILURE;
            }
        }

        if ($target === 'permissions' || $target === 'all') {
            $this->installPermissions();
        }

        if ($target === 'roles' || $target === 'all') {
            $this->installIntermediaryRoles();
        }

        if ($target === 'super-admin' || $target === 'all') {
            $this->installSuperAdmin();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->info('RBAC installation complete.');
        return Command::SUCCESS;
    }

    private function installPermissions(): void
    {
        $this->info('Installing permissions...');

        $created = 0;
        foreach (self::ENTITIES_WITH_CRUD as $entity) {
            foreach (self::CRUD_ACTIONS as $action) {
                $permission = Permission::firstOrCreate([
                    'name' => "{$entity}.{$action}",
                    'guard_name' => self::GUARD,
                ]);

                if ($permission->wasRecentlyCreated) {
                    $created++;
                }
            }
        }

        foreach (self::STANDALONE_PERMISSIONS as $name) {
            $permission = Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => self::GUARD,
            ]);

            if ($permission->wasRecentlyCreated) {
                $created++;
            }
        }

        $total = Permission::where('guard_name', self::GUARD)->count();
        $this->info("✓ Permissions: {$total} total ({$created} created in this run).");
    }

    private function installIntermediaryRoles(): void
    {
        $this->info('Installing intermediary roles (support/analyst/finance)...');

        foreach (self::INTERMEDIARY_ROLE_MATRIX as $roleName => $permissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => self::GUARD,
            ]);

            $role->syncPermissions($permissions);
        }

        $this->info('✓ Intermediary roles installed (matrix synced).');
    }

    private function installSuperAdmin(): void
    {
        $this->info('Installing super-admin role + user assignment...');

        $roleName = config('user.acl.super_admin_role');

        if (empty($roleName)) {
            $this->warn('config(user.acl.super_admin_role) is empty — skipping super-admin install.');
            return;
        }

        $role = Role::firstOrCreate([
            'name' => $roleName,
            'guard_name' => self::GUARD,
        ]);

        $role->syncPermissions(
            Permission::where('guard_name', self::GUARD)->get(),
        );

        $emails = collect(config('user.acl.super_admins') ?? [])
            ->filter()
            ->map(fn ($e) => trim((string) $e))
            ->filter();

        $assigned = 0;
        $missing = [];

        foreach ($emails as $email) {
            $user = User::whereEmail($email)->first();

            if ($user === null) {
                $missing[] = $email;
                continue;
            }

            $user->assignRole($role);
            $assigned++;
        }

        $this->info("✓ Super-admin role installed. Users assigned: {$assigned}.");

        if (!empty($missing)) {
            $this->warn(
                'The following super-admin emails do not exist as users yet — they will gain the role on next user creation if re-run: '
                . implode(', ', $missing)
            );
        }
    }
}
