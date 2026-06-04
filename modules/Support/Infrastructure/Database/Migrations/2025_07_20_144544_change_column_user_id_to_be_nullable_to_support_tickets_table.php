<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            if(Schema::hasColumn('support_tickets', 'user_id')){
                $table->dropConstrainedForeignId('user_id');
            }

            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            if(Schema::hasColumn('support_tickets', 'user_id')){
                $table->dropConstrainedForeignId('user_id');
            }

            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
        });
    }
};
