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
        Schema::table('lab_tests', function (Blueprint $table) {
            // Link to Service (Billing)
            if (!Schema::hasColumn('lab_tests', 'service_id')) {
                $table->foreignId('service_id')->nullable()->after('id')->constrained('services')->nullOnDelete();
            }

            // Template Layout (e.g. 'urine', 'stool', 'default')
            if (!Schema::hasColumn('lab_tests', 'template_layout')) {
                $table->string('template_layout')->default('default')->after('category');
            }

            // Pregnancy Flag
            if (!Schema::hasColumn('lab_tests', 'is_pregnancy_test')) {
                $table->boolean('is_pregnancy_test')->default(false)->after('is_panel');
            }

            // Price (if caching price on lab_test table as well)
            if (!Schema::hasColumn('lab_tests', 'price')) {
                $table->decimal('price', 10, 2)->nullable()->after('units');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lab_tests', function (Blueprint $table) {
            $table->dropForeign(['service_id']);
            $table->dropColumn(['service_id', 'template_layout', 'is_pregnancy_test', 'price']);
        });
    }
};
