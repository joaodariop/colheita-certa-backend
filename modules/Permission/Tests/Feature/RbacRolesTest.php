<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Permission\Infrastructure\Database\Seeders\PermissionSeeder;
use Modules\Permission\Infrastructure\Database\Seeders\RoleSeeder;
use Modules\Permission\Role;
use Modules\User\User;

uses(RefreshDatabase::class);

const EXPECTED_INTERMEDIARY_ROLES = ['support', 'analyst', 'finance'];

beforeEach(function (): void {
    (new PermissionSeeder())->run();
    (new RoleSeeder())->run();
});

// ─── catalog completeness ────────────────────────────────────────────────────

it('seeds the 3 intermediary roles', function (): void {
    foreach (EXPECTED_INTERMEDIARY_ROLES as $roleName) {
        expect(Role::where('name', $roleName)->where('guard_name', 'web')->exists())
            ->toBeTrue("Role $roleName should exist");
    }
});

// ─── support: leitura ampla, sem write/delete e sem insight ─────────────────

it('grants support role: read-only across user/tenant/report/plan/payment/audit', function (): void {
    $user = User::factory()->create();
    $user->assignRole('support');

    foreach (['tenant.read', 'user.read', 'report.read', 'plan.read', 'payment.read', 'audit.read'] as $p) {
        expect($user->can($p))->toBeTrue("support should have $p");
    }
});

it('blocks support from any write/delete or insight', function (): void {
    $user = User::factory()->create();
    $user->assignRole('support');

    foreach (['tenant.write', 'tenant.delete', 'plan.write', 'payment.write', 'insight.read'] as $p) {
        expect($user->can($p))->toBeFalse("support should NOT have $p");
    }
});

// ─── analyst: leitura + visões salvas + insights agregados ─────────────────

it('grants analyst role: read + view.* + insight.read', function (): void {
    $user = User::factory()->create();
    $user->assignRole('analyst');

    foreach (['tenant.read', 'report.read', 'plan.read', 'view.read', 'view.write', 'view.delete', 'insight.read'] as $p) {
        expect($user->can($p))->toBeTrue("analyst should have $p");
    }
});

it('blocks analyst from operational write/delete (não é operador)', function (): void {
    $user = User::factory()->create();
    $user->assignRole('analyst');

    foreach (['report.write', 'report.delete', 'tenant.write', 'payment.write', 'audit.read'] as $p) {
        expect($user->can($p))->toBeFalse("analyst should NOT have $p");
    }
});

// ─── finance: financeiro completo + insight (MRR/ARR dashboards) ─────────

it('grants finance role: payment.{read,write} + plan.{read,write} + tenant.read + insight.read', function (): void {
    $user = User::factory()->create();
    $user->assignRole('finance');

    foreach (['payment.read', 'payment.write', 'plan.read', 'plan.write', 'tenant.read', 'insight.read'] as $p) {
        expect($user->can($p))->toBeTrue("finance should have $p");
    }
});

it('blocks finance from delete operations e audit (least privilege)', function (): void {
    $user = User::factory()->create();
    $user->assignRole('finance');

    foreach (['payment.delete', 'plan.delete', 'tenant.delete', 'audit.read'] as $p) {
        expect($user->can($p))->toBeFalse("finance should NOT have $p");
    }
});

// ─── idempotência ────────────────────────────────────────────────────────────

it('is idempotent — running RoleSeeder twice does not duplicate', function (): void {
    $countAfterFirst = Role::whereIn('name', EXPECTED_INTERMEDIARY_ROLES)->count();

    (new RoleSeeder())->run();
    $countAfterSecond = Role::whereIn('name', EXPECTED_INTERMEDIARY_ROLES)->count();

    expect($countAfterFirst)->toBe(3)
        ->and($countAfterSecond)->toBe(3);
});

it('is idempotent on permission assignments — re-run does not stack permissions', function (): void {
    $analyst = Role::where('name', 'analyst')->firstOrFail();
    $countBeforeRerun = $analyst->permissions()->count();

    (new RoleSeeder())->run();
    $analyst->refresh();
    $countAfterRerun = $analyst->permissions()->count();

    expect($countAfterRerun)->toBe($countBeforeRerun);
});
