<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fix #6: Add direct lab_order_id FK to bills table
 * so we don't have to guess which lab order belongs to a bill
 * via a fragile time-window query.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (!Schema::hasColumn('bills', 'lab_order_id')) {
                $table->foreignId('lab_order_id')
                    ->nullable()
                    ->after('lab_partner_id')
                    ->constrained('lab_orders')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (Schema::hasColumn('bills', 'lab_order_id')) {
                $table->dropForeign(['lab_order_id']);
                $table->dropColumn('lab_order_id');
            }
        });
    }
};
