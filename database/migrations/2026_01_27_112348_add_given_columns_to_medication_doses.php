<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('medication_doses', function (Blueprint $table) {
            // Add columns to track who gave the dose and notes
            if (!Schema::hasColumn('medication_doses', 'given_by_user_id')) {
                $table->foreignId('given_by_user_id')->nullable()->constrained('users');
            }
            if (!Schema::hasColumn('medication_doses', 'notes')) {
                $table->text('notes')->nullable();
            }
            // Ensure given_at exists (sometimes it might be missing)
            if (!Schema::hasColumn('medication_doses', 'given_at')) {
                $table->dateTime('given_at')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('medication_doses', function (Blueprint $table) {
            $table->dropForeign(['given_by_user_id']);
            $table->dropColumn(['given_by_user_id', 'notes', 'given_at']);
        });
    }
};
