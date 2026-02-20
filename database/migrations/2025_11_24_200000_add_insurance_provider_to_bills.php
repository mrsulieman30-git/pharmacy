<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (!Schema::hasColumn('bills', 'insurance_provider_id')) {
                $table->foreignId('insurance_provider_id')->nullable()->after('patient_id')->constrained('insurance_providers')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (Schema::hasColumn('bills', 'insurance_provider_id')) {
                $table->dropForeign(['insurance_provider_id']);
                $table->dropColumn('insurance_provider_id');
            }
        });
    }
};
