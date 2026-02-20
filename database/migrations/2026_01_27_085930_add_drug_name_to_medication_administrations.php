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
            // Add drug_name if it doesn't exist
            if (!Schema::hasColumn('medication_administrations', 'drug_name')) {
                $table->string('drug_name')->nullable()->after('order_item_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medication_administrations', function (Blueprint $table) {
            if (Schema::hasColumn('medication_administrations', 'drug_name')) {
                $table->dropColumn('drug_name');
            }
        });
    }
};
