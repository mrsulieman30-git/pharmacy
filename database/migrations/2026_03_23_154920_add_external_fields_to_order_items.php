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
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'service_id')) {
                $table->dropForeign(['service_id']);
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('service_id')->nullable()->change();
            $table->string('item_name')->nullable()->after('service_id');
            $table->boolean('is_external')->default(false)->after('item_name');
            $table->foreign('service_id')->references('id')->on('services')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'service_id')) {
                $table->dropForeign(['service_id']);
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('service_id')->nullable(false)->change();
            $table->dropColumn(['item_name', 'is_external']);
            $table->foreign('service_id')->references('id')->on('services');
        });
    }
};
