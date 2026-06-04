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
        Schema::create('materials', function (Blueprint $collection) {
//            $collection->uuid('id')->primary();
            $collection->foreignUuid('category_id')->constrained('categories')->cascadeOnDelete();
            $collection->foreignUuid('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $collection->string('name');
            $collection->string('species')->nullable();
            $collection->string('common_name')->nullable();
            $collection->decimal('sack_weight', 10, 2)->default(60);
            $collection->timestamps();
            $collection->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
