<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Permission\Role;
use Modules\User\User;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

const EXPECTED_PERMISSIONS_TOTAL = 34; // 11 entities × 3 actions + 1 standalone

it('runs `rbac:install --target=all` and seeds permissions + roles + super-admin', function (): void {
    $exitCode = $this->artisan('rbac:install', ['--target' => 'all', '--force' => true])
        ->run();

    expect($exitCode)->toBe(0);

    expect(Permission::where('guard_name', 'web')->count())
        ->toBe(EXPECTED_PERMISSIONS_TOTAL);

    expect(Role::where('name', 'support')->exists())->toBeTrue();
    expect(Role::where('name', 'analyst')->exists())->toBeTrue();
    expect(Role::where('name', 'finance')->exists())->toBeTrue();

    $superAdminRole = config('user.acl.super_admin_role');
    expect(Role::where('name', $superAdminRole)->exists())->toBeTrue();
});

it('runs --target=permissions only — installs all permissions', function (): void {
    // Note: migrations of seed (2026_05_07 + 2026_05_08) already populate
    // permissions+roles via RefreshDatabase, so we can only assert that
    // permissions are present and that the command exits cleanly.
    $exitCode = $this->artisan('rbac:install', ['--target' => 'permissions', '--force' => true])
        ->run();

    expect($exitCode)->toBe(0);
    expect(Permission::where('guard_name', 'web')->count())->toBe(EXPECTED_PERMISSIONS_TOTAL);
});

it('runs --target=roles requiring permissions to already exist', function (): void {
    $this->artisan('rbac:install', ['--target' => 'permissions', '--force' => true])->run();

    $exitCode = $this->artisan('rbac:install', ['--target' => 'roles', '--force' => true])
        ->run();

    expect($exitCode)->toBe(0);

    $support = Role::where('name', 'support')->first();
    expect($support)->not->toBeNull();
    expect($support->hasPermissionTo('tenant.read'))->toBeTrue();
    expect($support->hasPermissionTo('plan.write'))->toBeFalse();

    $analyst = Role::where('name', 'analyst')->first();
    expect($analyst->hasPermissionTo('insight.read'))->toBeTrue();
    expect($analyst->hasPermissionTo('view.write'))->toBeTrue();

    $finance = Role::where('name', 'finance')->first();
    expect($finance->hasPermissionTo('payment.write'))->toBeTrue();
});

it('runs --target=super-admin and assigns role to configured emails', function (): void {
    $email = collect(config('user.acl.super_admins'))->filter()->first();

    if (empty($email)) {
        $this->markTestSkipped('No super-admin email configured for this environment.');
    }

    $user = User::factory()->create(['email' => trim($email)]);

    $this->artisan('rbac:install', ['--target' => 'permissions', '--force' => true])->run();
    $this->artisan('rbac:install', ['--target' => 'super-admin', '--force' => true])->run();

    $superAdminRole = config('user.acl.super_admin_role');
    expect($user->fresh()->hasRole($superAdminRole))->toBeTrue();
    expect($user->fresh()->can('plan.delete'))->toBeTrue();
});

it('rejects an invalid --target value', function (): void {
    $exitCode = $this->artisan('rbac:install', ['--target' => 'unknown', '--force' => true])
        ->run();

    expect($exitCode)->toBe(1);
});

it('is idempotent — re-running keeps the same row counts', function (): void {
    $this->artisan('rbac:install', ['--target' => 'all', '--force' => true])->run();
    $permsAfterFirst = Permission::count();
    $rolesAfterFirst = Role::count();

    $this->artisan('rbac:install', ['--target' => 'all', '--force' => true])->run();

    expect(Permission::count())->toBe($permsAfterFirst);
    expect(Role::count())->toBe($rolesAfterFirst);
});

it('preserves backwards compat — existing seeders still work via Artisan::call', function (): void {
    (new \Modules\Permission\Infrastructure\Database\Seeders\PermissionSeeder())->run();
    (new \Modules\Permission\Infrastructure\Database\Seeders\RoleSeeder())->run();

    expect(Permission::where('guard_name', 'web')->count())->toBe(EXPECTED_PERMISSIONS_TOTAL);
    expect(Role::where('name', 'analyst')->exists())->toBeTrue();
});
