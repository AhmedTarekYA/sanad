<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('whatsapp_conversations', 'assigned_crm_user_id')) {
            return;
        }

        Schema::table('whatsapp_conversations', function (Blueprint $table): void {
            $table->foreignId('assigned_crm_user_id')->nullable()->after('crm_user_id')
                ->constrained('crm_users')->nullOnDelete();
            $table->index(['crm_user_id', 'assigned_crm_user_id'], 'wa_conversations_assignee_idx');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('whatsapp_conversations', 'assigned_crm_user_id')) {
            return;
        }

        Schema::table('whatsapp_conversations', function (Blueprint $table): void {
            if (Schema::hasIndex('whatsapp_conversations', 'wa_conversations_assignee_idx')) {
                $table->dropIndex('wa_conversations_assignee_idx');
            }
            $table->dropConstrainedForeignId('assigned_crm_user_id');
        });
    }
};
