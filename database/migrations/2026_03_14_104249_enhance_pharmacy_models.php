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
        // 1. Update Services table with Pharmacy specific fields
        Schema::table('services', function (Blueprint $table) {
            if (!Schema::hasColumn('services', 'is_controlled_substance')) {
                $table->boolean('is_controlled_substance')->default(false)->after('department');
            }
            if (!Schema::hasColumn('services', 'requires_prescription')) {
                $table->boolean('requires_prescription')->default(false)->after('is_controlled_substance');
            }
            if (!Schema::hasColumn('services', 'loyalty_points_eligible')) {
                $table->boolean('loyalty_points_eligible')->default(true)->after('requires_prescription');
            }
            if (!Schema::hasColumn('services', 'age_restriction')) {
                $table->integer('age_restriction')->nullable()->after('loyalty_points_eligible');
            }
            if (!Schema::hasColumn('services', 'billing_code')) {
                $table->string('billing_code')->nullable()->after('code');
            }
            if (!Schema::hasColumn('services', 'medication_route')) {
                $table->string('medication_route')->nullable()->after('billing_code'); // PO, IV, IM, etc
            }
        });

        // 2. Update Patients table with Loyalty Points
        Schema::table('patients', function (Blueprint $table) {
            $table->integer('loyalty_points')->default(0)->after('allergies');
            $table->text('profile_notes')->nullable()->after('loyalty_points');
        });

        // 3. Create Pharmacy Returns Table
        Schema::create('pharmacy_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispensation_id')->constrained('pharmacy_dispensations');
            $table->foreignId('returned_by_user_id')->constrained('users');
            $table->integer('quantity_returned');
            $table->string('reason_code'); // Expired, Wrong Item, Patient Discharge, etc.
            $table->boolean('restocked')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 4. Update Pharmacy Dispensations for Inpatient & ADC
        Schema::table('pharmacy_dispensations', function (Blueprint $table) {
            $table->string('batch_number_dispensed')->nullable()->after('quantity_dispensed');
            $table->date('expiry_date_dispensed')->nullable()->after('batch_number_dispensed');
            $table->string('adc_machine_id')->nullable()->after('verified_at');
            $table->string('dispense_location')->nullable()->after('adc_machine_id');
            $table->string('dispense_type')->default('Standard')->after('dispense_location'); // Standard, Unit-Dose, Cart-Fill
            $table->text('pharmacist_notes')->nullable()->after('dispense_type');
        });

        // 5. Update Prescriptions table (Created earlier)
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->foreignId('patient_id')->nullable()->constrained();
            $table->foreignId('prescriber_id')->nullable()->constrained('users');
            $table->string('prescription_number')->unique()->after('id');
            $table->date('date_prescribed');
            $table->date('expiry_date')->nullable();
            $table->text('ocr_text')->nullable();
            $table->string('image_path')->nullable();
            $table->string('status')->default('Active'); // Active, Expired, Fulfilled, Invalid
        });

        // 6. Create Prescription Items Table
        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained();
            $table->string('dosage_instructions');
            $table->integer('quantity_prescribed');
            $table->integer('quantity_dispensed')->default(0);
            $table->integer('refills_authorized')->default(0);
            $table->integer('refills_used')->default(0);
            $table->timestamps();
        });

        // 7. Update InventoryItems for ADC min/max and automation
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->integer('maximum_stock_level')->nullable()->after('reorder_level');
            $table->boolean('auto_replenish')->default(false)->after('maximum_stock_level');
            $table->string('storage_location')->nullable()->after('auto_replenish'); // Ward bin, ADC slot, Fridge
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn(['maximum_stock_level', 'auto_replenish', 'storage_location']);
        });

        Schema::dropIfExists('prescription_items');

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropForeign(['patient_id']);
            $table->dropForeign(['prescriber_id']);
            $table->dropColumn([
                'patient_id', 'prescriber_id', 'prescription_number',
                'date_prescribed', 'expiry_date', 'ocr_text', 'image_path', 'status'
            ]);
        });

        Schema::table('pharmacy_dispensations', function (Blueprint $table) {
            $table->dropColumn([
                'batch_number_dispensed', 'expiry_date_dispensed',
                'adc_machine_id', 'dispense_location', 'dispense_type', 'pharmacist_notes'
            ]);
        });

        Schema::dropIfExists('pharmacy_returns');

        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['loyalty_points', 'profile_notes']);
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'is_controlled_substance', 'requires_prescription',
                'loyalty_points_eligible', 'age_restriction', 'billing_code', 'medication_route'
            ]);
        });
    }
};
