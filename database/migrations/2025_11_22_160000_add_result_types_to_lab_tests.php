<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_tests', function (Blueprint $table) {
            // 1. result_type: 'number', 'select', 'text'
            if (!Schema::hasColumn('lab_tests', 'result_type')) {
                $table->string('result_type')->default('text')->after('units');
            }

            // 2. result_config: JSON field to store options or precision settings
            // e.g. { "options": ["Positive", "Negative"], "decimals": false }
            if (!Schema::hasColumn('lab_tests', 'result_config')) {
                $table->json('result_config')->nullable()->after('result_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lab_tests', function (Blueprint $table) {
            $table->dropColumn(['result_type', 'result_config']);
        });
    }
};
