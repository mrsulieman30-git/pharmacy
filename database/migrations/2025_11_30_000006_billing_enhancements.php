<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add Consultation Fee to Users (Doctors)
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'consultation_fee')) {
                $table->decimal('consultation_fee', 10, 2)->nullable()->after('speciality')
                      ->comment('Custom consultation fee for this doctor');
            }
        });

        // 2. Ensure Order Items can handle "Payment Pending"
        // (No schema change needed for string column, but conceptually this marks the change)
        // If you were using an ENUM, you would need to modify it here.
        // Assuming 'status' is a VARCHAR/STRING.
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('consultation_fee');
        });
    }
};
