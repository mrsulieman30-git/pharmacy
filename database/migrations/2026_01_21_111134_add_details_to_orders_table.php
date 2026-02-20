<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            // Add order_date if it doesn't exist
            if (!Schema::hasColumn('orders', 'order_date')) {
                $table->dateTime('order_date')->nullable()->after('appointment_id');
            }

            // Add priority if it doesn't exist
            if (!Schema::hasColumn('orders', 'priority')) {
                $table->string('priority')->default('Routine')->after('status');
            }
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['order_date', 'priority']);
        });
    }
};
