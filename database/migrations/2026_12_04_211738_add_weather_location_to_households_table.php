<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('households', function (Blueprint $table) {
            $table->string('weather_place')->nullable()->after('name');
            $table->decimal('weather_latitude', 8, 5)->nullable()->after('weather_place');
            $table->decimal('weather_longitude', 8, 5)->nullable()->after('weather_latitude');
        });
    }

    public function down(): void
    {
        Schema::table('households', function (Blueprint $table) {
            $table->dropColumn(['weather_place', 'weather_latitude', 'weather_longitude']);
        });
    }
};
