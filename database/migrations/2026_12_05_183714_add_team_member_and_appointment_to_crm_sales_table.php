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
        Schema::table('crm_sales', function (Blueprint $table) {
            $table->foreignId('team_member_id')->nullable()->constrained('crm_team_members')->nullOnDelete();
            $table->dateTime('appointment_at')->nullable()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('crm_sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_member_id');
            $table->dropIndex(['appointment_at']);
            $table->dropColumn('appointment_at');
        });
    }
};
