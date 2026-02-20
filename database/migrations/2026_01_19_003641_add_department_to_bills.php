<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            // Distinguish between 'General' (Main Cashier) and 'Pharmacy' (Pharmacy Cashier)
            if (!Schema::hasColumn('bills', 'department')) {
                $table->string('department')->default('General')->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn('department');
        });
    }
};
