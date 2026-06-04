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
        Schema::create('reports', function (Blueprint $collection) {
//            $collection->uuid('id')->primary();
//            $collection->foreignUuid('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $collection->string('tenant_id');
            $collection->foreignUuid('farm_id')->constrained('farms')->cascadeOnDelete();
            $collection->foreignUuid('category_id')->constrained('categories')->cascadeOnDelete();
            $collection->date('planting_date');
            $collection->date('harvest_date');
            $collection->text('fertilization');
            $collection->timestamps();
            $collection->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
