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
        Schema::create('farm_tenants', function (Blueprint $collection) {
            $collection->foreignUuid('farm_id')->constrained('farms')->cascadeOnDelete();
//            $collection->foreignUuid('tenant_id')->constrained()->cascadeOnDelete();
            $collection->string('tenant_id');
            $collection->timestamps();
            $collection->primary(['farm_id', 'tenant_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('farm_tenants');
    }
};
