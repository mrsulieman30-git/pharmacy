<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE chat_conversations MODIFY COLUMN `type` ENUM('direct', 'group', 'channel') NOT NULL DEFAULT 'direct'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE chat_conversations MODIFY COLUMN `type` ENUM('direct', 'group') NOT NULL DEFAULT 'direct'");
    }
};
