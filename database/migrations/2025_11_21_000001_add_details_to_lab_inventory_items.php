<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_inventory_items', function (Blueprint $table) {
            // Adding fields missing from original migration to match the Controller
            $table->string('brand')->nullable()->after('name');
            $table->string('sub_category')->nullable()->after('item_type'); // e.g. Hematology, Serology
            $table->string('batch_number')->nullable()->after('sku');
            $table->date('expiry_date')->nullable()->after('batch_number');
            $table->string('currency', 3)->default('USD')->after('unit_cost');
            $table->string('photo_url')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('lab_inventory_items', function (Blueprint $table) {
            $table->dropColumn(['brand', 'sub_category', 'batch_number', 'expiry_date', 'currency', 'photo_url']);
        });
    }
};
