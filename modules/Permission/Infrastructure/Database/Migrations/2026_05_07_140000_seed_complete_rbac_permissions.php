<?php

use Illuminate\Database\Migrations\Migration;
use Modules\Permission\Infrastructure\Database\Seeders\PermissionSeeder;
use Modules\Permission\Infrastructure\Database\Seeders\SuperAdminSeeder;

return new class extends Migration {
    /**
     * Sincroniza o RBAC completo em qualquer ambiente.
     *
     * Cobre as permissions: blog/faq/script/user/tenant/audit/plan/payment/report/insight/view.{read,write,delete}
     * + permission (standalone). Garante que super_admin retém todas. Idempotente —
     * pode ser re-executado sem efeito colateral.
     */
    public function up(): void
    {
        (new PermissionSeeder())->run();
        (new SuperAdminSeeder())->run();
    }

    /**
     * Permissions e atribuições de role NÃO são revertidas automaticamente para
     * evitar perda de configuração de produção. Caso seja necessário desfazer,
     * fazê-lo via migration explícita posterior com escopo controlado.
     */
    public function down(): void
    {
        // intentionally empty
    }
};
