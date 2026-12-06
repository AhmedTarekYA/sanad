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
        Schema::table('crm_ai_assistants', function (Blueprint $table) {
            $table->string('mode', 30)->default('suggestions');
            $table->string('timezone')->default('Africa/Cairo');
            $table->json('business_hours')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('crm_ai_assistants', function (Blueprint $table) {
            $table->dropColumn(['mode', 'timezone', 'business_hours']);
        });
    }
};
