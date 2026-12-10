<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_conversation_assignment_events')) {
            Schema::create('whatsapp_conversation_assignment_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id');
                $table->foreignId('conversation_id');
                $table->foreignId('actor_crm_user_id')->nullable();
                $table->foreignId('from_crm_user_id')->nullable();
                $table->foreignId('to_crm_user_id')->nullable();
                $table->string('actor_name');
                $table->string('from_name')->nullable();
                $table->string('to_name')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'conversation_id', 'created_at'], 'wa_assignment_timeline_idx');
            });
        }

        $foreignKeys = Schema::getForeignKeys('whatsapp_conversation_assignment_events');
        foreach ([
            ['tenant_id', 'crm_users', 'cascade'],
            ['conversation_id', 'whatsapp_conversations', 'cascade'],
            ['actor_crm_user_id', 'crm_users', 'set null'],
            ['from_crm_user_id', 'crm_users', 'set null'],
            ['to_crm_user_id', 'crm_users', 'set null'],
        ] as [$column, $references, $onDelete]) {
            if (collect($foreignKeys)->contains(fn (array $key): bool => $key['columns'] === [$column])) {
                continue;
            }

            Schema::table('whatsapp_conversation_assignment_events', function (Blueprint $table) use ($column, $references, $onDelete): void {
                $table->foreign($column, 'wa_assignment_'.$column.'_fk')->references('id')->on($references)->onDelete($onDelete);
            });
        }

        if (! Schema::hasIndex('whatsapp_conversation_assignment_events', 'wa_assignment_timeline_idx')) {
            Schema::table('whatsapp_conversation_assignment_events', function (Blueprint $table): void {
                $table->index(['tenant_id', 'conversation_id', 'created_at'], 'wa_assignment_timeline_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_conversation_assignment_events');
    }
};
