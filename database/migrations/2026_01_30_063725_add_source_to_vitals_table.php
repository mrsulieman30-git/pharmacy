<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('vitals', function (Blueprint $table) {
        if (!Schema::hasColumn('vitals', 'source')) {
            $table->string('source')->default('OPD')->after('patient_id');
        }
        // Add entered_by_user_id if it's missing (to match new logic)
        if (!Schema::hasColumn('vitals', 'entered_by_user_id')) {
            $table->foreignId('entered_by_user_id')->nullable()->constrained('users');
        }
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vitals', function (Blueprint $table) {
            //
        });
    }
};
