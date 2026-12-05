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
        Schema::table('whatsapp_messages', function (Blueprint $table): void {
            $table->foreignId('sent_by_crm_user_id')->nullable()->constrained('crm_users')->nullOnDelete();
            $table->index(['crm_user_id', 'direction', 'wa_timestamp', 'sent_by_crm_user_id'], 'wa_messages_sender_analytics_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table): void {
            $table->dropIndex('wa_messages_sender_analytics_idx');
            $table->dropConstrainedForeignId('sent_by_crm_user_id');
        });
    }
};
