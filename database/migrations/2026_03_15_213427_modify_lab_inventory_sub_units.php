<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add sub_units column to track how many tests/pieces per main unit (e.g. 25 Kits per Box)
        Schema::table('lab_inventory_items', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_inventory_items', 'sub_units')) {
                $table->integer('sub_units')->default(1)->after('unit');
            }
        });

        // Change quantity_in_stock and reorder_level to decimal to support fractional deductions (e.g., 0.04 Box)
        // SQLite doesn't natively support modifying column types easily, so we use string/numeric under the hood
        // but Laravel's decimal modifier works for creating new tables. Since we are modifying, we will just use DB statement
        if (config('database.default') !== 'sqlite') {
            Schema::table('lab_inventory_items', function (Blueprint $table) {
                $table->decimal('quantity_in_stock', 10, 2)->change();
                $table->decimal('reorder_level', 10, 2)->change();
            });

            Schema::table('lab_test_inventory_item', function (Blueprint $table) {
                $table->decimal('quantity_used', 10, 2)->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lab_inventory_items', function (Blueprint $table) {
            $table->dropColumn('sub_units');
        });
    }
};
