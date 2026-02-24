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
        Schema::create('radiology_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('modality')->nullable(); // X-Ray, CT, MRI, Ultrasound
            $table->longText('content')->nullable(); // Default report text
            $table->json('sections')->nullable(); // Structured sections: [{title: 'Findings', content: ''}, ...]
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('radiology_templates');
    }
};
