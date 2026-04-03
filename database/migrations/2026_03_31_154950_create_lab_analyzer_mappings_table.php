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
        Schema::create('lab_analyzer_mappings', function (Blueprint $table) {
            $table->id();
            $table->string('analyzer_id')->nullable(); // Optional: ID for specific analyzer model
            $table->string('analyzer_code'); // Code sent by the machine (e.g., 'HGB')
            $table->foreignId('lab_test_id')->constrained('lab_tests')->onDelete('cascade');
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['analyzer_id', 'analyzer_code'], 'idx_analyzer_mapping');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lab_analyzer_mappings');
    }
};
