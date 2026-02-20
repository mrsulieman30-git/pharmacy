<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('vitals', function (Blueprint $table) {
            if (!Schema::hasColumn('vitals', 'recorded_at')) {
                // Stores the actual time the vital was taken (defaults to now)
                $table->dateTime('recorded_at')->nullable()->useCurrent()->after('notes');
            }
        });
    }

    public function down()
    {
        Schema::table('vitals', function (Blueprint $table) {
            $table->dropColumn('recorded_at');
        });
    }
};
