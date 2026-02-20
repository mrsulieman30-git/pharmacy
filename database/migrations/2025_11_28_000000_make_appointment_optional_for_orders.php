<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Fix Orders Table
        // External orders don't have an internal appointment or doctor initially
        Schema::table('orders', function (Blueprint $table) {
            // Check columns exist before changing to avoid errors on fresh runs
            if (Schema::hasColumn('orders', 'appointment_id')) {
                $table->foreignId('appointment_id')->nullable()->change();
            }
            if (Schema::hasColumn('orders', 'doctor_id')) {
                $table->foreignId('doctor_id')->nullable()->change();
            }
        });

        // 2. Fix Bills Table
        // Direct billing from external labs also lacks an appointment_id
        Schema::table('bills', function (Blueprint $table) {
            if (Schema::hasColumn('bills', 'appointment_id')) {
                $table->foreignId('appointment_id')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        // We generally don't revert nullable changes to avoid data consistency issues
        // during development, but structure is kept here for completeness.
    }
};
