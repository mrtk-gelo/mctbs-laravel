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
        Schema::table('damage_reports', function (Blueprint $table): void {
            $table->text('condition_before')->nullable()->after('description');
            $table->text('condition_after')->nullable()->after('condition_before');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('damage_reports', function (Blueprint $table): void {
            $table->dropColumn(['condition_before', 'condition_after']);
        });
    }
};
