<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_results', function (Blueprint $table) {
            // 1. Allow storing the specific test ID (for panel components)
            if (!Schema::hasColumn('lab_results', 'lab_test_id')) {
                $table->foreignId('lab_test_id')->nullable()->after('order_item_id')->constrained('lab_tests');
            }

            // 2. Track printing
            if (!Schema::hasColumn('lab_results', 'printed_at')) {
                $table->timestamp('printed_at')->nullable()->after('verified_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lab_results', function (Blueprint $table) {
            $table->dropColumn(['lab_test_id', 'printed_at']);
        });
    }
};
