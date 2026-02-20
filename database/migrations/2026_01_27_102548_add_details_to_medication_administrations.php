<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('medication_administrations', function (Blueprint $table) {
            if (!Schema::hasColumn('medication_administrations', 'frequency')) {
                $table->integer('frequency')->default(1)->after('dose');
            }
            if (!Schema::hasColumn('medication_administrations', 'duration_days')) {
                $table->integer('duration_days')->default(1)->after('frequency');
            }
        });
    }

    public function down()
    {
        Schema::table('medication_administrations', function (Blueprint $table) {
            $table->dropColumn(['frequency', 'duration_days']);
        });
    }
};
