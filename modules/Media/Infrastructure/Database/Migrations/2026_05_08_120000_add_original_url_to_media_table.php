<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds `original_url` to media — suporte a fontes externas (CDN, URLs
 * absolutas) sem precisar baixar pro disco local.
 *
 * Usado primariamente pelo DemoSeeder (Picsum/Unsplash) e futuramente
 * pra mídia que vem de origens diversas (RevenueCat receipts, etc).
 *
 * Quando preenchido, o accessor `url()` do model Media retorna esse valor
 * direto, sem passar pelo Storage facade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->text('original_url')->nullable()->after('path');
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn('original_url');
        });
    }
};
