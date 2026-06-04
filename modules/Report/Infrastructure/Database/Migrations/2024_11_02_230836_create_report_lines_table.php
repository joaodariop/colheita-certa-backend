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
        Schema::create('report_lines', function(Blueprint $collection) {
            // $collection->uuid('id')->primary();
            $collection->foreignUuid('report_id')->constrained()->cascadeOnDelete();
            $collection->decimal('width', 10, 2);
            $collection->decimal('height', 10, 2);
            $collection->decimal('area', 10, 2);
            $collection->string('area_unit');
            $collection->decimal('weight', 10, 2);
            $collection->decimal('humidity', 10, 2)->default(14);
            $collection->timestamps();
            $collection->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_lines');
    }
};
