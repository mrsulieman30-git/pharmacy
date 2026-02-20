<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // Add 'department' if it doesn't exist
            if (!Schema::hasColumn('users', 'department')) {
                $table->string('department')->nullable()->after('email');
            }
            // Ensure 'role' exists (used in the query: where('role', 'Doctor'))
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('Staff')->after('department');
            }
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['department', 'role']);
        });
    }
};
