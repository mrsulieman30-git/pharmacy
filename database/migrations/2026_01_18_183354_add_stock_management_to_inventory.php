<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {

            // 1. Create 'quantity_in_stock' first if missing (base column)
            if (!Schema::hasColumn('inventory_items', 'quantity_in_stock')) {
                $table->integer('quantity_in_stock')->default(0);
            }

            // 2. Create 'item_type' BEFORE 'unit' relies on it
            if (!Schema::hasColumn('inventory_items', 'item_type')) {
                // If 'name' exists, put it after 'name', otherwise just add it
                if (Schema::hasColumn('inventory_items', 'name')) {
                    $table->string('item_type')->default('Drug')->after('name');
                } else {
                    $table->string('item_type')->default('Drug');
                }
            }

            // 3. Create 'unit' (Now safe to place after 'item_type' if it exists)
            if (!Schema::hasColumn('inventory_items', 'unit')) {
                if (Schema::hasColumn('inventory_items', 'item_type')) {
                    $table->string('unit')->default('Box')->after('item_type');
                } else {
                    $table->string('unit')->default('Box');
                }
            }

            // 4. Create 'reorder_level'
            if (!Schema::hasColumn('inventory_items', 'reorder_level')) {
                if (Schema::hasColumn('inventory_items', 'quantity_in_stock')) {
                    $table->integer('reorder_level')->default(10)->after('quantity_in_stock');
                } else {
                    $table->integer('reorder_level')->default(10);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            // Drop columns if rolling back
            $cols = ['item_type', 'unit', 'reorder_level', 'quantity_in_stock'];
            foreach($cols as $col) {
                if (Schema::hasColumn('inventory_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
