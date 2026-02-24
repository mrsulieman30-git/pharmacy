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
        Schema::table('radiology_reports', function (Blueprint $table) {
            $table->foreignId('radiology_template_id')->nullable()->constrained('radiology_templates')->nullOnDelete();
            $table->json('sections')->nullable(); // Store filled structured data
            $table->string('modality')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radiology_reports', function (Blueprint $table) {
            $table->dropForeign(['radiology_template_id']);
            $table->dropColumn(['radiology_template_id', 'sections', 'modality']);
        });
    }
};
