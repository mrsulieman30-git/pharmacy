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
        Schema::table('orders', function (Blueprint $table) {
            // Check if the old column exists and rename it to 'doctor_id'
            if (Schema::hasColumn('orders', 'ordered_by_user_id') && !Schema::hasColumn('orders', 'doctor_id')) {
                $table->renameColumn('ordered_by_user_id', 'doctor_id');
            }
            // If neither exists (fresh install case), create doctor_id
            elseif (!Schema::hasColumn('orders', 'doctor_id')) {
                $table->foreignId('doctor_id')->constrained('users');
            }

            // Ensure appointment_id exists (addressing the previous error hint)
            if (!Schema::hasColumn('orders', 'appointment_id')) {
                $table->foreignId('appointment_id')->nullable()->after('patient_id')->constrained('appointments');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'doctor_id')) {
                $table->renameColumn('doctor_id', 'ordered_by_user_id');
            }
        });
    }
};
