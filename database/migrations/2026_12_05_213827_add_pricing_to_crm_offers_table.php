<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm_offers', function (Blueprint $table): void {
            $table->decimal('price', 12, 2)->nullable();
            $table->string('discount_type', 20)->nullable();
            $table->decimal('discount_value', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('crm_offers', function (Blueprint $table): void {
            $table->dropColumn(['price', 'discount_type', 'discount_value']);
        });
    }
};
