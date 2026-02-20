<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('vitals', function (Blueprint $table) {
            if (!Schema::hasColumn('vitals', 'notes')) {
                $table->text('notes')->nullable()->after('respiratory_rate');
            }
        });
    }

    public function down()
    {
        Schema::table('vitals', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }
};
