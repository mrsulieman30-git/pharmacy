<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inventory', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory', 'brand')) {
                $table->string('brand')->nullable()->after('name');
            }
            if (!Schema::hasColumn('inventory', 'supplier')) {
                $table->string('supplier')->nullable()->after('brand');
            }
            if (!Schema::hasColumn('inventory', 'unit')) {
                $table->string('unit')->nullable()->after('quantity');
            }
            if (!Schema::hasColumn('inventory', 'unit_cost')) {
                $table->decimal('unit_cost', 10, 2)->default(0)->after('unit');
            }
            if (!Schema::hasColumn('inventory', 'currency')) {
                $table->string('currency')->default('USD')->after('unit_cost');
            }
            if (!Schema::hasColumn('inventory', 'sub_category')) {
                $table->string('sub_category')->nullable()->after('category')->comment('For Lab Departments');
            }
            if (!Schema::hasColumn('inventory', 'image_path')) {
                $table->string('image_path')->nullable()->after('location');
            }
            if (!Schema::hasColumn('inventory', 'sku')) {
                $table->string('sku')->nullable()->unique()->after('id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory', function (Blueprint $table) {
            $table->dropColumn([
                'brand', 'supplier', 'unit', 'unit_cost',
                'currency', 'sub_category', 'image_path', 'sku'
            ]);
        });
    }
};
