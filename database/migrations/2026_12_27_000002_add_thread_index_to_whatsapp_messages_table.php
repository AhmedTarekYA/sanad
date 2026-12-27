<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table): void {
            // The chat thread pages by id inside one tenant's conversation, both when it
            // scrolls up (id < before) and when it polls (id > after).
            $table->index(['crm_user_id', 'conversation_id', 'id'], 'wa_messages_thread_index');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table): void {
            $table->dropIndex('wa_messages_thread_index');
        });
    }
};
