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
        Schema::table('crm_users', function (Blueprint $table) {
            $table->foreignId('tenant_owner_id')->nullable()->constrained('crm_users')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('crm_users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_owner_id');
        });
    }
};
