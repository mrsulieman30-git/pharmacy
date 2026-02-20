<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {

            // 1. Critical Fix: Add 'name' if it is missing
            if (!Schema::hasColumn('inventory_items', 'name')) {
                $table->string('name')->after('id');
            }

            // 2. Add New Columns (Removed 'after' constraints to prevent future crashes)
            if (!Schema::hasColumn('inventory_items', 'brand')) {
                $table->string('brand')->nullable();
            }
            if (!Schema::hasColumn('inventory_items', 'batch_number')) {
                $table->string('batch_number')->nullable();
            }

            // Financials
            if (!Schema::hasColumn('inventory_items', 'unit_cost')) {
                $table->decimal('unit_cost', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('inventory_items', 'currency')) {
                $table->string('currency', 3)->default('USD');
            }
            if (!Schema::hasColumn('inventory_items', 'supplier')) {
                $table->string('supplier')->nullable();
            }

            // Clinical
            if (!Schema::hasColumn('inventory_items', 'expiry_date')) {
                $table->date('expiry_date')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            // Only drop if they exist
            $columns = ['name', 'brand', 'batch_number', 'unit_cost', 'currency', 'supplier', 'expiry_date'];
            foreach ($columns as $col) {
                if (Schema::hasColumn('inventory_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
