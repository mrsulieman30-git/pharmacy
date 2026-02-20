<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emergency_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');

            // Workflow Links
            $table->foreignId('bill_id')->nullable()->constrained('bills'); // Link to Finance
            $table->foreignId('admission_id')->nullable()->constrained('admissions'); // Link to IPD if admitted

            // Visit Details
            $table->timestamp('arrival_time');
            $table->string('chief_complaint');
            $table->enum('triage_level', ['1', '2', '3', '4', '5'])->default('3'); // ESI Levels (1=Resuscitation, 5=Non-urgent)

            // Initial Vitals (Captured at Triage)
            $table->string('bp_systolic')->nullable();
            $table->string('bp_diastolic')->nullable();
            $table->string('heart_rate')->nullable();
            $table->string('temperature')->nullable();
            $table->string('spo2')->nullable();
            $table->string('weight')->nullable(); // Important for pediatric meds

            // Status & Personnel
            $table->string('status')->default('Triage'); // Triage, Waiting, In-Treatment, Admitted, Discharged, Deceased
            $table->foreignId('registered_by_user_id')->constrained('users');
            $table->foreignId('assigned_doctor_id')->nullable()->constrained('users');

            $table->text('doctor_notes')->nullable();
            $table->timestamp('discharge_time')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_visits');
    }
};
