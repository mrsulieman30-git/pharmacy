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
        Schema::table('services', function (Blueprint $table) {
            // Check if column exists to prevent errors if re-running
            if (!Schema::hasColumn('services', 'code')) {
                // Add 'code' column after 'name', allowing nulls initially for existing data
                $table->string('code')->nullable()->after('name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            if (Schema::hasColumn('services', 'code')) {
                $table->dropColumn('code');
            }
        });
    }
};
