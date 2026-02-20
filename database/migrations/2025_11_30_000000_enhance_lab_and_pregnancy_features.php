<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Enhance Lab Tests
        Schema::table('lab_tests', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_tests', 'is_pregnancy_test')) {
                $table->boolean('is_pregnancy_test')->default(false)->after('is_panel');
                // Layouts: default, urine, stool, semen, cbc, culture
                $table->string('template_layout')->default('default')->after('result_config');
            }
        });

        // 2. Enhance Patients
        Schema::table('patients', function (Blueprint $table) {
            if (!Schema::hasColumn('patients', 'is_pregnant')) {
                $table->boolean('is_pregnant')->default(false)->after('gender');
                $table->json('pregnancy_details')->nullable()->after('is_pregnant'); // { lmp: date, edd: date, detected_at: timestamp }
            }
        });

        // 3. Lab Comments / Interpretations Library
        if (!Schema::hasTable('lab_comments')) {
            Schema::create('lab_comments', function (Blueprint $table) {
                $table->id();
                $table->string('shortcut')->nullable(); // e.g. "NORM"
                $table->text('content'); // The full comment
                $table->string('department')->nullable(); // 'Laboratory', 'Hematology', etc.
                $table->foreignId('lab_test_id')->nullable()->constrained('lab_tests')->nullOnDelete(); // Linked to specific test
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_comments');
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['is_pregnant', 'pregnancy_details']);
        });
        Schema::table('lab_tests', function (Blueprint $table) {
            $table->dropColumn(['is_pregnancy_test', 'template_layout']);
        });
    }
};
