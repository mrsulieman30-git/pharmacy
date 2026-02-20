<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            // Allow bills for non-registered users (Walk-ins)
            $table->unsignedBigInteger('patient_id')->nullable()->change();
            // Store guest name for reference
            if (!Schema::hasColumn('bills', 'guest_name')) {
                $table->string('guest_name')->nullable()->after('patient_id');
            }
        });
    }

    public function down(): void
    {
        // Reverting requires care if data exists, skipping strict revert for safety
    }
};
