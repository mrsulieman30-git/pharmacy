<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Notifications Table
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        // 2. Lab Partners Table (B2B Referral)
        if (!Schema::hasTable('lab_partners')) {
            Schema::create('lab_partners', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('contact_person')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->decimal('discount_percentage', 5, 2)->default(0);
                $table->decimal('credit_limit', 12, 2)->default(1000.00);
                $table->string('billing_cycle')->default('Monthly');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 3. Payrolls Table (HR)
        if (!Schema::hasTable('payrolls')) {
            Schema::create('payrolls', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users');
                $table->date('period_start');
                $table->date('period_end');
                $table->decimal('base_salary', 12, 2)->default(0);
                $table->decimal('commission_amount', 12, 2)->default(0);
                $table->decimal('shift_pay', 12, 2)->default(0);
                $table->decimal('deductions', 12, 2)->default(0);
                $table->decimal('bonus', 12, 2)->default(0);
                $table->decimal('net_total', 12, 2);
                $table->integer('shifts_worked')->default(0);
                $table->decimal('revenue_generated', 15, 2)->default(0);
                $table->string('status')->default('Pending');
                $table->date('payment_date')->nullable();
                $table->string('reference_no')->nullable();
                $table->timestamps();
            });
        }

        // 4. Expenses Table (Financials)
        if (!Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->string('category');
                $table->string('description')->nullable();
                $table->decimal('amount', 15, 2);
                $table->date('expense_date');
                $table->foreignId('recorded_by')->constrained('users');
                $table->string('reference_no')->nullable();
                $table->timestamps();
            });
        }

        // 5. Lab Comments (Interpretations)
        if (!Schema::hasTable('lab_comments')) {
            Schema::create('lab_comments', function (Blueprint $table) {
                $table->id();
                $table->string('shortcut')->nullable();
                $table->text('content');
                $table->string('department')->nullable();
                $table->foreignId('lab_test_id')->nullable()->constrained('lab_tests')->nullOnDelete();
                $table->timestamps();
            });
        }

        // --- MISSING COLUMNS CHECK ---

        // Users (HR Fields)
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'employment_type')) {
                $table->string('employment_type')->default('Full-time')->after('role');
                $table->string('compensation_type')->default('Salary')->after('employment_type');
                $table->decimal('fixed_salary', 12, 2)->default(0.00)->after('compensation_type');
                $table->decimal('commission_percentage', 5, 2)->default(0.00)->after('fixed_salary');
                $table->decimal('shift_rate', 10, 2)->default(0.00)->after('commission_percentage');
                $table->integer('salary_due_day')->default(1)->after('shift_rate');
                $table->string('currency')->default('USD')->after('salary_due_day');
            }
            if (!Schema::hasColumn('users', 'photo_path')) {
                $table->string('photo_path')->nullable()->after('password');
            }
        });

        // Patients (Pregnancy & History)
        Schema::table('patients', function (Blueprint $table) {
            if (!Schema::hasColumn('patients', 'is_pregnant')) {
                $table->boolean('is_pregnant')->default(false)->after('gender');
                $table->json('pregnancy_details')->nullable()->after('is_pregnant');
            }
            if (!Schema::hasColumn('patients', 'allergies')) {
                $table->json('allergies')->nullable()->after('addresses');
            }
            // Ensure these exist if missed
            if (!Schema::hasColumn('patients', 'past_medical_history')) $table->json('past_medical_history')->nullable();
            if (!Schema::hasColumn('patients', 'surgical_history')) $table->json('surgical_history')->nullable();
            if (!Schema::hasColumn('patients', 'family_history')) $table->json('family_history')->nullable();
        });

        // Lab Tests (Pregnancy Config)
        Schema::table('lab_tests', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_tests', 'is_pregnancy_test')) {
                $table->boolean('is_pregnancy_test')->default(false)->after('is_panel');
                $table->string('template_layout')->default('default')->after('result_config');
            }
        });

        // Bills (Tracking & Insurance)
        Schema::table('bills', function (Blueprint $table) {
            if (!Schema::hasColumn('bills', 'insurance_provider_id')) {
                $table->foreignId('insurance_provider_id')->nullable()->after('patient_id')->constrained('insurance_providers')->nullOnDelete();
            }
            if (!Schema::hasColumn('bills', 'lab_partner_id')) {
                $table->foreignId('lab_partner_id')->nullable()->after('insurance_provider_id')->constrained('lab_partners')->nullOnDelete();
            }
            if (!Schema::hasColumn('bills', 'created_by_user_id')) {
                $table->foreignId('created_by_user_id')->nullable()->after('status')->constrained('users');
            }
            // Make appointment optional for lab-to-lab bills
            if (Schema::hasColumn('bills', 'appointment_id')) {
                $table->foreignId('appointment_id')->nullable()->change();
            }
        });

        // Orders (Referrals)
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'lab_partner_id')) {
                $table->foreignId('lab_partner_id')->nullable()->after('doctor_id')->constrained('lab_partners');
            }
            // Make internal links optional for referrals
            if (Schema::hasColumn('orders', 'appointment_id')) {
                $table->foreignId('appointment_id')->nullable()->change();
            }
            if (Schema::hasColumn('orders', 'doctor_id')) {
                $table->foreignId('doctor_id')->nullable()->change();
            }
        });

        // Clinical Notes (Doctor Tracking)
        Schema::table('clinical_notes', function (Blueprint $table) {
            if (!Schema::hasColumn('clinical_notes', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('appointment_id')->constrained('users');
            }
            if (!Schema::hasColumn('clinical_notes', 'template_id')) {
                $table->foreignId('template_id')->nullable()->after('user_id')->constrained('templates');
            }
            if (!Schema::hasColumn('clinical_notes', 'provisional_diagnosis')) {
                $table->text('provisional_diagnosis')->nullable()->after('template_id');
            }
            if (!Schema::hasColumn('clinical_notes', 'data')) {
                $table->json('data')->nullable()->after('provisional_diagnosis');
            }
        });

        // Services (Costing)
        Schema::table('services', function (Blueprint $table) {
            if (!Schema::hasColumn('services', 'cost')) {
                $table->decimal('cost', 10, 2)->default(0.00)->after('price');
            }
        });

        // Templates (JSON Fields)
        Schema::table('templates', function (Blueprint $table) {
            if (!Schema::hasColumn('templates', 'fields')) {
                $table->json('fields')->nullable()->after('type');
            }
        });
    }

    public function down(): void
    {
        // No down method needed for a catch-up migration,
        // as reverting individual columns conditionally is complex and risky.
    }
};
