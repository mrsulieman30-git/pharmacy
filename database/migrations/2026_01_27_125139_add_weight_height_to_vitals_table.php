<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('vitals', function (Blueprint $table) {
            // Add Weight (Total 5 digits, 2 decimals, e.g., 120.50)
            if (!Schema::hasColumn('vitals', 'weight')) {
                $table->decimal('weight', 5, 2)->nullable()->after('respiratory_rate')->comment('Weight in KG');
            }

            // Add Height (e.g., 180.50)
            if (!Schema::hasColumn('vitals', 'height')) {
                $table->decimal('height', 5, 2)->nullable()->after('weight')->comment('Height in CM');
            }
        });
    }

    public function down()
    {
        Schema::table('vitals', function (Blueprint $table) {
            $table->dropColumn(['weight', 'height']);
        });
    }
};
