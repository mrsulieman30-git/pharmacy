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
        Schema::create('system_templates', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('content');
            $table->string('category')->nullable()->comment('E.g., Radiology, Laboratory, Pharmacy, General');
            $table->foreignId('department_id')->nullable()->constrained('wards')->nullOnDelete(); // or lab departments later
            $table->string('shortcut')->nullable()->comment('Optional specific shortcut key combination');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_templates');
    }
};
