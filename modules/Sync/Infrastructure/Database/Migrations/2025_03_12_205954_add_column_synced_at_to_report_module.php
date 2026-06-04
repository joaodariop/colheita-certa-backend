<?php

use Illuminate\Database\Migrations\Migration;
use MongoDB\Laravel\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    protected $connection = 'mongodb';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        collect(config('sync.models'))->each(function ($model, $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->timestamp('synced_at')->nullable();
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        collect(config('sync.models'))->each(function ($model, $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('synced_at');
            });
        });
    }
};
