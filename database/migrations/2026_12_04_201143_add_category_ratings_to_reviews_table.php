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
        Schema::table('reviews', function (Blueprint $table) {
            $table->unsignedTinyInteger('service_rating')->nullable()->after('rating');
            $table->unsignedTinyInteger('accommodation_rating')->nullable()->after('service_rating');
            $table->unsignedTinyInteger('environment_rating')->nullable()->after('accommodation_rating');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['service_rating', 'accommodation_rating', 'environment_rating']);
        });
    }
};
