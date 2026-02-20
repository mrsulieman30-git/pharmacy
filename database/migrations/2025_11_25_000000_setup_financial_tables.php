<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create Expenses Table
        if (!Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->string('category'); // HR, Utilities, Supplies, Reagents, Pharmacy
                $table->string('description')->nullable();
                $table->decimal('amount', 15, 2);
                $table->date('expense_date');
                $table->foreignId('recorded_by')->constrained('users');
                $table->string('reference_no')->nullable();
                $table->timestamps();
            });
        }

        // 2. Add Cost to Services (for Profitability analysis)
        Schema::table('services', function (Blueprint $table) {
            if (!Schema::hasColumn('services', 'cost')) {
                $table->decimal('cost', 10, 2)->default(0.00)->after('price');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::table('services', function (Blueprint $table) {
            if (Schema::hasColumn('services', 'cost')) {
                $table->dropColumn('cost');
            }
        });
    }
};
