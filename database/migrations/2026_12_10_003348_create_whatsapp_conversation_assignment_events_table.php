<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_conversation_assignment_events')) {
            return;
        }

        Schema::create('whatsapp_conversation_assignment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('crm_users')->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained('whatsapp_conversations')->cascadeOnDelete();
            $table->foreignId('actor_crm_user_id')->nullable()->constrained('crm_users')->nullOnDelete();
            $table->foreignId('from_crm_user_id')->nullable()->constrained('crm_users')->nullOnDelete();
            $table->foreignId('to_crm_user_id')->nullable()->constrained('crm_users')->nullOnDelete();
            $table->string('actor_name');
            $table->string('from_name')->nullable();
            $table->string('to_name')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'conversation_id', 'created_at'], 'wa_assignment_timeline_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_conversation_assignment_events');
    }
};
