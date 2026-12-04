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
        Schema::table('units', function (Blueprint $table): void {
            $table->json('pricing_tiers')->nullable();
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->json('pricing_tiers')->nullable();
            $table->string('pricing_tier_type', 20)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn(['pricing_tiers', 'pricing_tier_type']);
        });

        Schema::table('units', function (Blueprint $table): void {
            $table->dropColumn('pricing_tiers');
        });
    }
};
