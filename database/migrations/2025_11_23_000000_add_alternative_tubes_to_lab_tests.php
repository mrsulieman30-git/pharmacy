<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_tests', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_tests', 'alternative_tube_type')) {
                $table->string('alternative_tube_type')->nullable()->after('tube_type');
                $table->string('alternative_tube_color')->nullable()->after('tube_color');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lab_tests', function (Blueprint $table) {
            $table->dropColumn(['alternative_tube_type', 'alternative_tube_color']);
        });
    }
};
