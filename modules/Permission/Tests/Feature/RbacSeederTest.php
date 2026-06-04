<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Permission\Infrastructure\Database\Seeders\PermissionSeeder;
use Modules\Permission\Infrastructure\Database\Seeders\SuperAdminSeeder;
use Modules\Permission\Role;
use Modules\User\User;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

const EXPECTED_CRUD_ENTITIES = [
    'blog', 'faq', 'script',
    'user', 'tenant', 'audit',
    'plan', 'payment',
    'report',
    'insight', 'view',
];
const EXPECTED_STANDALONE = ['permission'];

it('seeds the complete RBAC permission catalog', function (): void {
    (new PermissionSeeder())->run();

    foreach (EXPECTED_CRUD_ENTITIES as $entity) {
        foreach (['read', 'write', 'delete'] as $action) {
            expect(Permission::where('name', "$entity.$action")->where('guard_name', 'web')->exists())
                ->toBeTrue("Permission $entity.$action should exist");
        }
    }

    foreach (EXPECTED_STANDALONE as $name) {
        expect(Permission::where('name', $name)->where('guard_name', 'web')->exists())
            ->toBeTrue("Permission $name should exist");
    }

    $expectedTotal = count(EXPECTED_CRUD_ENTITIES) * 3 + count(EXPECTED_STANDALONE);
    expect(Permission::where('guard_name', 'web')->count())->toBe($expectedTotal);
});

it('is idempotent — running PermissionSeeder twice does not duplicate', function (): void {
    (new PermissionSeeder())->run();
    $countAfterFirstRun = Permission::where('guard_name', 'web')->count();

    (new PermissionSeeder())->run();
    $countAfterSecondRun = Permission::where('guard_name', 'web')->count();

    expect($countAfterSecondRun)->toBe($countAfterFirstRun);
});

it('is idempotent — running SuperAdminSeeder twice does not duplicate role', function (): void {
    (new PermissionSeeder())->run();

    (new SuperAdminSeeder())->run();
    $rolesAfterFirstRun = Role::where('name', config('user.acl.super_admin_role'))->count();

    (new SuperAdminSeeder())->run();
    $rolesAfterSecondRun = Role::where('name', config('user.acl.super_admin_role'))->count();

    expect($rolesAfterFirstRun)->toBe(1)
        ->and($rolesAfterSecondRun)->toBe(1);
});

it('grants every seeded permission to the super_admin role', function (): void {
    (new PermissionSeeder())->run();
    (new SuperAdminSeeder())->run();

    $role = Role::where('name', config('user.acl.super_admin_role'))->firstOrFail();
    $allPermissions = Permission::where('guard_name', 'web')->pluck('name')->all();

    foreach ($allPermissions as $permissionName) {
        expect($role->hasPermissionTo($permissionName))
            ->toBeTrue("super_admin should have permission $permissionName");
    }
});

it('grants the super_admin role real authorization over the new RBAC scope', function (): void {
    (new PermissionSeeder())->run();
    (new SuperAdminSeeder())->run();

    $user = User::factory()->create();
    $user->assignRole(config('user.acl.super_admin_role'));

    $criticalChecks = [
        'plan.read', 'plan.write', 'plan.delete',
        'payment.read', 'payment.write', 'payment.delete',
        'tenant.read', 'tenant.write', 'tenant.delete',
        'report.read', 'report.write', 'report.delete',
        'audit.read',
        'insight.read',
        'view.read', 'view.write', 'view.delete',
    ];

    foreach ($criticalChecks as $permissionName) {
        expect($user->can($permissionName))
            ->toBeTrue("super_admin user should be able to $permissionName");
    }
});
