<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Blood Donors (The "CIA Profile")
        if (!Schema::hasTable('blood_donors')) {
            Schema::create('blood_donors', function (Blueprint $table) {
                $table->id();
                $table->string('full_name');
                $table->string('national_id')->nullable();
                $table->integer('age');
                $table->string('gender');
                $table->string('blood_group'); // A+, B-, etc.
                $table->string('contact_no');
                $table->text('address')->nullable();

                // Clinical
                $table->decimal('weight', 5, 2)->nullable();
                $table->decimal('hemoglobin_level', 5, 2)->nullable();
                $table->json('medical_history')->nullable(); // JSON for checklist (HIV, Hep B, etc.)
                $table->string('donation_type')->default('Voluntary'); // Voluntary, Replacement
                $table->string('recipient_name')->nullable(); // If replacement

                $table->date('last_donation_date')->nullable();
                $table->string('status')->default('Eligible'); // Eligible, Deferred, Banned
                $table->timestamps();
            });
        }

        // 2. Blood Bags (The "Virtual Fridge" Inventory)
        if (!Schema::hasTable('blood_bags')) {
            Schema::create('blood_bags', function (Blueprint $table) {
                $table->id();
                $table->foreignId('donor_id')->nullable()->constrained('blood_donors');
                $table->string('bag_number')->unique(); // Barcode
                $table->string('blood_group');
                $table->string('component_type')->default('Whole Blood'); // RBC, Plasma, Platelets
                $table->string('anticoagulant_type')->default('CPDA-1'); // CPDA-1, SAGM, etc.
                $table->decimal('volume_ml', 5, 2);

                // Locations
                $table->string('storage_location')->default('Fridge 1');
                $table->string('shelf_position')->nullable(); // e.g., A1, B3

                // Dates
                $table->dateTime('collected_at');
                $table->dateTime('expires_at');

                $table->string('status')->default('Available'); // Available, Reserved, Transfused, Discarded
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }

        // 3. Fridge Temperature Logs
        if (!Schema::hasTable('fridge_logs')) {
            Schema::create('fridge_logs', function (Blueprint $table) {
                $table->id();
                $table->string('fridge_name');
                $table->decimal('temperature', 4, 1);
                $table->foreignId('checked_by')->constrained('users');
                $table->timestamp('checked_at');
                $table->string('status'); // Normal, Warning, Critical
                $table->text('action_taken')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fridge_logs');
        Schema::dropIfExists('blood_bags');
        Schema::dropIfExists('blood_donors');
    }
};
