<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create Lab Partners Table
        if (!Schema::hasTable('lab_partners')) {
            Schema::create('lab_partners', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('contact_person')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();

                // Business Logic
                $table->decimal('discount_percentage', 5, 2)->default(0); // e.g., 30.00 for 30%
                $table->decimal('credit_limit', 12, 2)->default(1000.00);
                $table->string('billing_cycle')->default('Monthly'); // Daily, Weekly, Monthly

                // Portal Access
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // The login account

                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Link Orders to Lab Partner
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'lab_partner_id')) {
                $table->foreignId('lab_partner_id')->nullable()->after('doctor_id')->constrained('lab_partners');
            }
        });

        // 3. Link Bills to Lab Partner
        Schema::table('bills', function (Blueprint $table) {
            if (!Schema::hasColumn('bills', 'lab_partner_id')) {
                $table->foreignId('lab_partner_id')->nullable()->after('insurance_provider_id')->constrained('lab_partners');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            if (Schema::hasColumn('bills', 'lab_partner_id')) {
                $table->dropForeign(['lab_partner_id']);
                $table->dropColumn('lab_partner_id');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'lab_partner_id')) {
                $table->dropForeign(['lab_partner_id']);
                $table->dropColumn('lab_partner_id');
            }
        });

        Schema::dropIfExists('lab_partners');
    }
};
