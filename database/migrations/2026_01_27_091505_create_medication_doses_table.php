<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('medication_doses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medication_administration_id')->constrained()->onDelete('cascade');
            $table->dateTime('scheduled_time');
            $table->dateTime('given_at')->nullable();
            $table->string('status')->default('Pending'); // Pending, Given, Missed, Skipped
            $table->foreignId('given_by_user_id')->nullable()->constrained('users');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('medication_doses');
    }
};
