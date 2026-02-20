<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('payrolls')) {
            Schema::create('payrolls', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users');
                $table->date('period_start');
                $table->date('period_end');

                // Earnings Breakdown
                $table->decimal('base_salary', 12, 2)->default(0);
                $table->decimal('commission_amount', 12, 2)->default(0);
                $table->decimal('shift_pay', 12, 2)->default(0);
                $table->decimal('deductions', 12, 2)->default(0);
                $table->decimal('bonus', 12, 2)->default(0);
                $table->decimal('net_total', 12, 2);

                // Metadata
                $table->integer('shifts_worked')->default(0);
                $table->decimal('revenue_generated', 15, 2)->default(0); // For reference

                $table->string('status')->default('Pending'); // Pending, Paid
                $table->date('payment_date')->nullable();
                $table->string('reference_no')->nullable();

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
