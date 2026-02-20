<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create Lab Orders table to group tests under a unique Accession Number
        if (!Schema::hasTable('lab_orders')) {
            Schema::create('lab_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
                // Link to the main clinical order (e.g. from Doctor)
                $table->foreignId('order_id')->nullable()->constrained('orders')->onDelete('cascade');
                // The Unique Lab ID (Accession Number)
                $table->string('lab_ref')->unique();
                $table->timestamps();
            });
        }

        // 2. Link Lab Results to this Lab Order
        Schema::table('lab_results', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_results', 'lab_order_id')) {
                $table->foreignId('lab_order_id')->nullable()->after('order_item_id')->constrained('lab_orders');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lab_results', function (Blueprint $table) {
            $table->dropForeign(['lab_order_id']);
            $table->dropColumn('lab_order_id');
        });
        Schema::dropIfExists('lab_orders');
    }
};
