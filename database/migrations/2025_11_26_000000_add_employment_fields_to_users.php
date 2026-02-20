<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'employment_type')) {
                $table->string('employment_type')->default('Full-time')->after('role'); // Full-time, Contractor, Part-time
                $table->string('compensation_type')->default('Salary')->after('employment_type'); // Salary, Commission, Per Shift, Salary + Commission

                // Financials
                $table->decimal('fixed_salary', 12, 2)->default(0.00)->after('compensation_type');
                $table->decimal('commission_percentage', 5, 2)->default(0.00)->after('fixed_salary'); // 0-100%
                $table->decimal('shift_rate', 10, 2)->default(0.00)->after('commission_percentage');

                // Config
                $table->integer('salary_due_day')->default(1)->after('shift_rate'); // Day of month (1-31)
                $table->string('currency')->default('USD')->after('salary_due_day');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'employment_type', 'compensation_type', 'fixed_salary',
                'commission_percentage', 'shift_rate', 'salary_due_day', 'currency'
            ]);
        });
    }
};
