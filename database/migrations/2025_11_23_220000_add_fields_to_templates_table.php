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
        // 1. Create table if it doesn't exist
        if (!Schema::hasTable('templates')) {
            Schema::create('templates', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('type')->default('General');
                $table->json('fields')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Update table if it exists but misses columns
        Schema::table('templates', function (Blueprint $table) {
            if (!Schema::hasColumn('templates', 'type')) {
                $table->string('type')->default('General')->after('name');
            }

            if (!Schema::hasColumn('templates', 'fields')) {
                $table->json('fields')->nullable()->after('type');
            }
            
            if (!Schema::hasColumn('templates', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('fields');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('templates')) {
            Schema::table('templates', function (Blueprint $table) {
                if (Schema::hasColumn('templates', 'fields')) {
                    $table->dropColumn('fields');
                }
            });
        }
    }
};