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
        // 1. Update lab_tests table with missing columns required by the seeder
        Schema::table('lab_tests', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_tests', 'code')) {
                $table->string('code')->nullable()->after('name')->index();
            }
            if (!Schema::hasColumn('lab_tests', 'description')) {
                $table->text('description')->nullable()->after('code');
            }
            // Ensure unit column exists if not already
            if (!Schema::hasColumn('lab_tests', 'units')) {
                $table->string('units')->nullable()->after('name');
            }
        });

        // 2. Force Reset Reference Ranges Table
        // We drop it first to ensure the structure matches exactly what the seeder expects
        Schema::dropIfExists('reference_ranges');

        Schema::create('reference_ranges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_test_id')->constrained('lab_tests')->onDelete('cascade');
            $table->string('gender')->default('All'); // All, Male, Female
            $table->float('age_min')->default(0);     // In Years
            $table->float('age_max')->default(120);
            $table->float('range_low')->nullable();
            $table->float('range_high')->nullable();
            $table->float('critical_low')->nullable();
            $table->float('critical_high')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reference_ranges');

        Schema::table('lab_tests', function (Blueprint $table) {
            // Only drop columns if they exist to avoid rollback errors
            if (Schema::hasColumn('lab_tests', 'code')) {
                $table->dropColumn('code');
            }
            if (Schema::hasColumn('lab_tests', 'description')) {
                $table->dropColumn('description');
            }
        });
    }
};
