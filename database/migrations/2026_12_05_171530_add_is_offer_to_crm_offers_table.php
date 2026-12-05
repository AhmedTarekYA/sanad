<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm_offers', function (Blueprint $table): void {
            $table->boolean('is_offer')->default(false);
        });

        DB::table('crm_offers')->update(['is_offer' => true]);
    }

    public function down(): void
    {
        Schema::table('crm_offers', function (Blueprint $table): void {
            $table->dropColumn('is_offer');
        });
    }
};
