<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Force the column to allow NULL values
        DB::statement("ALTER TABLE inventory_items MODIFY service_id BIGINT UNSIGNED NULL");
    }

    public function down(): void
    {
        // Revert if necessary (make it NOT NULL again)
        // DB::statement("ALTER TABLE inventory_items MODIFY service_id BIGINT UNSIGNED NOT NULL");
    }
};
