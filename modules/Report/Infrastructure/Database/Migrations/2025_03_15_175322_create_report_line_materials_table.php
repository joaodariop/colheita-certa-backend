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
        Schema::create('report_line_materials', function (Blueprint $collection) {
            $collection->foreignUuid('report_line_id')->constrained('report_lines')->cascadeOnDelete();
            $collection->foreignUuid('material_id')->constrained('materials')->cascadeOnDelete();
            $collection->timestamps();
            $collection->primary(['report_line_id', 'material_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_line_materials');
    }
};
