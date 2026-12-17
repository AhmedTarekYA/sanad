<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('crm_push_tokens')) {
            return;
        }

        Schema::create('crm_push_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('crm_user_id')->constrained('crm_users')->cascadeOnDelete();
            $table->string('token', 255)->unique();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index('crm_user_id', 'crm_push_tokens_user_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_push_tokens');
    }
};
