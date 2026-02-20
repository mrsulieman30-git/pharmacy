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
        Schema::table('clinical_notes', function (Blueprint $table) {
            if (!Schema::hasColumn('clinical_notes', 'user_id')) {
                // Add user_id (The clinician/doctor writing the note)
                // Placing it after appointment_id for cleaner structure
                $table->foreignId('user_id')->nullable()->after('appointment_id')->constrained('users');
            }

            // Ensure other columns needed by the seeder exist
            if (!Schema::hasColumn('clinical_notes', 'template_id')) {
                $table->foreignId('template_id')->nullable()->after('user_id')->constrained('templates');
            }

            if (!Schema::hasColumn('clinical_notes', 'provisional_diagnosis')) {
                $table->text('provisional_diagnosis')->nullable()->after('template_id');
            }

            if (!Schema::hasColumn('clinical_notes', 'data')) {
                $table->json('data')->nullable()->after('provisional_diagnosis');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clinical_notes', function (Blueprint $table) {
            if (Schema::hasColumn('clinical_notes', 'user_id')) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            }
        });
    }
};
