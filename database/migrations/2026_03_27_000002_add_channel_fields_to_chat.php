<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->string('department')->nullable()->after('name');
        });

        Schema::table('chat_participants', function (Blueprint $table) {
            $table->boolean('is_admin_observer')->default(false)->after('last_read_at');
        });
    }

    public function down(): void
    {
        Schema::table('chat_conversations', function (Blueprint $table) {
            $table->dropColumn('department');
        });
        Schema::table('chat_participants', function (Blueprint $table) {
            $table->dropColumn('is_admin_observer');
        });
    }
};
