<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('vitals', function (Blueprint $table) {
            // Allow appointment_id to be empty (for IPD/Emergency patients)
            $table->foreignId('appointment_id')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('vitals', function (Blueprint $table) {
            // Reverting would be risky if nulls exist, but strictly speaking:
            // $table->foreignId('appointment_id')->nullable(false)->change();
        });
    }
};
