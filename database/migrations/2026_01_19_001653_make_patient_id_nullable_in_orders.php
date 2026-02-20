<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Allow Guest Orders (Walk-ins)
            $table->unsignedBigInteger('patient_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Revert (Warning: Only possible if no nulls exist)
        // Schema::table('orders', function (Blueprint $table) {
        //     $table->unsignedBigInteger('patient_id')->nullable(false)->change();
        // });
    }
};
