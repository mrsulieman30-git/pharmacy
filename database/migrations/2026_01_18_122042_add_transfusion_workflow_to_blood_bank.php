<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Update Blood Donors Table
        Schema::table('blood_donors', function (Blueprint $table) {
            // Only add 'linked_patient_id' if it doesn't exist
            if (!Schema::hasColumn('blood_donors', 'linked_patient_id')) {
                $table->foreignId('linked_patient_id')->nullable()->constrained('patients')->nullOnDelete();
            }

            // Only add 'status' if it doesn't exist (Fixing your error)
            if (!Schema::hasColumn('blood_donors', 'status')) {
                $table->string('status')->default('Eligible');
            }

            // Add disqualification reason if missing
            if (!Schema::hasColumn('blood_donors', 'disqualification_reason')) {
                $table->text('disqualification_reason')->nullable();
            }
        });

        // 2. Update Blood Bags Table
        Schema::table('blood_bags', function (Blueprint $table) {
            if (!Schema::hasColumn('blood_bags', 'is_screened')) {
                $table->boolean('is_screened')->default(false);
            }
            if (!Schema::hasColumn('blood_bags', 'is_safe')) {
                $table->boolean('is_safe')->default(false);
            }
            if (!Schema::hasColumn('blood_bags', 'reserved_for_patient_id')) {
                $table->foreignId('reserved_for_patient_id')->nullable()->constrained('patients');
            }
        });

        // 3. Create Transfusion Requests Table (Doctors Order)
        if (!Schema::hasTable('blood_transfusion_requests')) {
            Schema::create('blood_transfusion_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->constrained();
                $table->foreignId('requested_by_user_id')->constrained('users');
                $table->string('blood_group_requested'); // e.g. "O+" or "Any"
                $table->string('component_type')->default('Whole Blood');
                $table->integer('units_required');
                $table->string('urgency')->default('Routine'); // Routine, Urgent, Critical
                $table->string('indication')->nullable(); // Diagnosis
                $table->string('status')->default('Pending'); // Pending, Cross-Matching, Ready, Completed, Rejected
                $table->timestamps();
            });
        }

        // 4. Create Cross Matches Table (Lab Work)
        if (!Schema::hasTable('blood_cross_matches')) {
            Schema::create('blood_cross_matches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transfusion_request_id')->constrained('blood_transfusion_requests')->onDelete('cascade');
                $table->foreignId('blood_bag_id')->constrained('blood_bags');
                $table->string('compatibility_status')->default('Pending'); // Pending, Compatible, Incompatible
                $table->foreignId('tested_by_user_id')->nullable()->constrained('users');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Reverse operations
        Schema::dropIfExists('blood_cross_matches');
        Schema::dropIfExists('blood_transfusion_requests');

        if (Schema::hasTable('blood_bags')) {
            Schema::table('blood_bags', function (Blueprint $table) {
                $table->dropColumn(['is_screened', 'is_safe', 'reserved_for_patient_id']);
            });
        }

        if (Schema::hasTable('blood_donors')) {
            Schema::table('blood_donors', function (Blueprint $table) {
                // Be careful dropping 'status' if it existed before, but usually safe for rollbacks
                $table->dropColumn(['linked_patient_id', 'disqualification_reason']);
            });
        }
    }
};
