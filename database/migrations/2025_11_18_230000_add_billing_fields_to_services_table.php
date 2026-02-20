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
            // Billing Code (CPT/Internal) - This is the missing column causing your error
            if (!Schema::hasColumn('services', 'code')) {
                $table->string('code')->nullable()->after('name')->index();
            }

            // Description for invoices
            if (!Schema::hasColumn('services', 'description')) {
                $table->text('description')->nullable()->after('price');
            }

            // Category for grouping (Consultation, Lab, Pharmacy)
            if (!Schema::hasColumn('services', 'category')) {
                $table->string('category')->nullable()->default('General')->after('description');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['code', 'description', 'category']);
        });
    }
};
