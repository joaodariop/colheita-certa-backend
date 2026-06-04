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
        Schema::create('report_export_statuses', function(Blueprint $collection) {
            $collection->foreignUuid('report_export_id')->constrained('report_exports')->cascadeOnDelete();
            $collection->string('status')->default(\Modules\Report\Enums\ReportExportStatusEnum::PENDING);
            $collection->timestamps();
            $collection->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_export_statuses');
    }
};
