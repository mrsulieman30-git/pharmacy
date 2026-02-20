<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('emergency_visits', function (Blueprint $table) {
            // Workflow Links
            if (!Schema::hasColumn('emergency_visits', 'bill_id')) {
                $table->foreignId('bill_id')->nullable()->after('patient_id')->constrained('bills');
            }
            if (!Schema::hasColumn('emergency_visits', 'admission_id')) {
                $table->foreignId('admission_id')->nullable()->after('bill_id')->constrained('admissions');
            }

            // Clinical Vitals (Synergy Mode)
            if (!Schema::hasColumn('emergency_visits', 'bp_systolic')) {
                $table->string('bp_systolic')->nullable()->after('triage_level');
                $table->string('bp_diastolic')->nullable()->after('bp_systolic');
                $table->string('heart_rate')->nullable()->after('bp_diastolic');
                $table->string('temperature')->nullable()->after('heart_rate');
                $table->string('spo2')->nullable()->after('temperature');
                $table->string('weight')->nullable()->after('spo2');
            }

            // Doctor & Notes
            if (!Schema::hasColumn('emergency_visits', 'assigned_doctor_id')) {
                $table->foreignId('assigned_doctor_id')->nullable()->after('status')->constrained('users');
            }
            if (!Schema::hasColumn('emergency_visits', 'doctor_notes')) {
                $table->text('doctor_notes')->nullable()->after('assigned_doctor_id');
            }

            // Discharge Timestamp (The specific error you saw)
            if (!Schema::hasColumn('emergency_visits', 'discharge_time')) {
                $table->timestamp('discharge_time')->nullable()->after('doctor_notes');
            }

            // Update Triage Level to be ENUM if it was string
            // We verify if it exists first, assuming migration '2025_08_14...' created it as string
            // We can leave it as string or modify it. Let's keep it compatible.
        });
    }

    public function down()
    {
        Schema::table('emergency_visits', function (Blueprint $table) {
            $table->dropForeign(['bill_id']);
            $table->dropForeign(['admission_id']);
            $table->dropForeign(['assigned_doctor_id']);
            $table->dropColumn([
                'bill_id', 'admission_id',
                'bp_systolic', 'bp_diastolic', 'heart_rate', 'temperature', 'spo2', 'weight',
                'assigned_doctor_id', 'doctor_notes', 'discharge_time'
            ]);
        });
    }
};
