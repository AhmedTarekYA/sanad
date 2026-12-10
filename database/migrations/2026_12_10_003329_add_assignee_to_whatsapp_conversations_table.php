<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_conversations', function (Blueprint $table): void {
            $table->foreignId('assigned_crm_user_id')->nullable()->after('crm_user_id')
                ->constrained('crm_users')->nullOnDelete();
            $table->index(['crm_user_id', 'assigned_crm_user_id'], 'wa_conversations_assignee_idx');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_conversations', function (Blueprint $table): void {
            $table->dropIndex('wa_conversations_assignee_idx');
            $table->dropConstrainedForeignId('assigned_crm_user_id');
        });
    }
};
