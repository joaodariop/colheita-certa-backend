<?php

use Illuminate\Database\Migrations\Migration;
use Modules\Permission\Infrastructure\Database\Seeders\RoleSeeder;

/**
 * Sincroniza as 3 roles intermediárias do RBAC (support/analyst/finance) em
 * qualquer ambiente.
 *
 * Restaura o trabalho do PR-3 (Onda 0) que apareceu fechado no GitHub mas
 * não chegou ao develop por anomalia em stack de PRs encadeados. Sem essas
 * roles, o módulo Intelligence (e qualquer feature que dependa de roles
 * intermediárias) fica sem assignment válido em produção.
 *
 * Depende de 2026_05_07_140000_seed_complete_rbac_permissions ter rodado —
 * RoleSeeder usa syncPermissions(), que precisa das permissions existirem.
 *
 * Idempotente. down() vazio para evitar perda de configuração em produção.
 */
return new class extends Migration {
    public function up(): void
    {
        (new RoleSeeder())->run();
    }

    public function down(): void
    {
        // intentionally empty — não destruir roles em produção
    }
};
