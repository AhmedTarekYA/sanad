<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->longText('ai_summary')->nullable()->after('unread_count');
            $table->unsignedInteger('ai_summary_message_count')->default(0)->after('ai_summary');
            $table->timestamp('ai_summary_updated_at')->nullable()->after('ai_summary_message_count');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->dropColumn(['ai_summary', 'ai_summary_message_count', 'ai_summary_updated_at']);
        });
    }
};
