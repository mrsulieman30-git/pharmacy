<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('medication_administrations', function (Blueprint $table) {
            // Make scheduled_time optional for the parent record
            if (Schema::hasColumn('medication_administrations', 'scheduled_time')) {
                $table->dateTime('scheduled_time')->nullable()->change();
            }

            // Ensure these columns exist (Requested by you)
            if (!Schema::hasColumn('medication_administrations', 'frequency')) {
                $table->integer('frequency')->default(1);
            }
            if (!Schema::hasColumn('medication_administrations', 'duration_days')) {
                $table->integer('duration_days')->default(1);
            }
        });
    }

    public function down()
    {
        // No down needed for safety
    }
};
