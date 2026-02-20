<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blood_bags', function (Blueprint $table) {
            // Add 'collected_by' if missing (good for traceability)
            if (!Schema::hasColumn('blood_bags', 'collected_by')) {
                $table->foreignId('collected_by')->nullable()->constrained('users');
            }

            // Add 'discharged_by' (Who released the bag)
            if (!Schema::hasColumn('blood_bags', 'discharged_by')) {
                $table->foreignId('discharged_by')->nullable()->constrained('users');
            }

            // Add 'discharged_at' (When it was released)
            if (!Schema::hasColumn('blood_bags', 'discharged_at')) {
                $table->timestamp('discharged_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('blood_bags', function (Blueprint $table) {
            $table->dropColumn(['collected_by', 'discharged_by', 'discharged_at']);
        });
    }
};
