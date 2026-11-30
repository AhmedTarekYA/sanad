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
        Schema::table('whatsapp_business_settings', function (Blueprint $table) {
            $table->text('webhook_verify_token')->nullable()->change();
            $table->text('app_secret')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_business_settings', function (Blueprint $table) {
            $table->string('webhook_verify_token')->nullable()->change();
            $table->string('app_secret')->nullable()->change();
        });
    }
};
