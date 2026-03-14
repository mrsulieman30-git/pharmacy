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
        Schema::table('services', function (Blueprint $table) {
            $table->text('drug_info')->nullable()->after('description');
            $table->string('image_path')->nullable()->after('drug_info');
            $table->json('diseases_treated')->nullable()->after('image_path');
        });

        // Also add image to inventory_items just in case specific batches have different branding/photos
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->text('drug_info')->nullable()->after('description');
            $table->string('image_path')->nullable()->after('drug_info');
            $table->json('diseases_treated')->nullable()->after('image_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['drug_info', 'image_path', 'diseases_treated']);
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn(['drug_info', 'image_path', 'diseases_treated']);
        });
    }
};
