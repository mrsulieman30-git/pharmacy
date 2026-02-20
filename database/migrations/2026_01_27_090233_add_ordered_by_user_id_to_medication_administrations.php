<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('medication_administrations', function (Blueprint $table) {
            // Add ordered_by_user_id if it doesn't exist
            if (!Schema::hasColumn('medication_administrations', 'ordered_by_user_id')) {
                $table->foreignId('ordered_by_user_id')
                      ->nullable()
                      ->after('status')
                      ->constrained('users')
                      ->nullOnDelete(); // Keep record even if user is deleted
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medication_administrations', function (Blueprint $table) {
            if (Schema::hasColumn('medication_administrations', 'ordered_by_user_id')) {
                $table->dropForeign(['ordered_by_user_id']);
                $table->dropColumn('ordered_by_user_id');
            }
        });
    }
};
