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
        Schema::table('inventory_items', function (Blueprint $table) {
            // Check if column exists before adding to prevent errors
            if (!Schema::hasColumn('inventory_items', 'service_id')) {
                // Link to the 'services' table.
                // Nullable because some items (like cleaning supplies) might not be billable services.
                $table->foreignId('service_id')
                      ->nullable()
                      ->after('id')
                      ->constrained('services')
                      ->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            if (Schema::hasColumn('inventory_items', 'service_id')) {
                // Drop foreign key first, then the column
                $table->dropForeign(['service_id']);
                $table->dropColumn('service_id');
            }
        });
    }
};
