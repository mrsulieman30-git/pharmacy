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
        // 1. Ensure the table exists (Safety check)
        if (!Schema::hasTable('lab_orders')) {
            Schema::create('lab_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
                $table->foreignId('order_id')->nullable()->constrained('orders')->onDelete('cascade');
                $table->string('lab_ref')->unique();
                $table->timestamps();
            });
        }

        // 2. Add the missing 'lab_ref' column SAFELY for existing data
        if (Schema::hasTable('lab_orders') && !Schema::hasColumn('lab_orders', 'lab_ref')) {

            // Step A: Add column as NULLABLE first to avoid unique constraint violation on creation
            Schema::table('lab_orders', function (Blueprint $table) {
                $table->string('lab_ref')->nullable()->after('order_id');
            });

            // Step B: Populate existing rows with unique Lab Refs
            // We generate a temporary unique ID based on the row ID (e.g., LAB-OLD-001)
            $existingOrders = DB::table('lab_orders')->whereNull('lab_ref')->get();
            foreach ($existingOrders as $order) {
                DB::table('lab_orders')
                    ->where('id', $order->id)
                    ->update([
                        'lab_ref' => 'LAB-OLD-' . str_pad($order->id, 5, '0', STR_PAD_LEFT)
                    ]);
            }

            // Step C: Now that all rows have values, change column to NOT NULL and add UNIQUE index
            Schema::table('lab_orders', function (Blueprint $table) {
                $table->string('lab_ref')->nullable(false)->change();
                $table->unique('lab_ref');
            });
        }

        // 3. Ensure lab_results has the link (Safety check)
        if (Schema::hasTable('lab_results')) {
            Schema::table('lab_results', function (Blueprint $table) {
                if (!Schema::hasColumn('lab_results', 'lab_order_id')) {
                    $table->foreignId('lab_order_id')->nullable()->after('order_item_id')->constrained('lab_orders');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('lab_orders')) {
            Schema::table('lab_orders', function (Blueprint $table) {
                if (Schema::hasColumn('lab_orders', 'lab_ref')) {
                    // Drop the index first if exists
                    $table->dropUnique(['lab_ref']);
                    $table->dropColumn('lab_ref');
                }
            });
        }
    }
};
