<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->string('ical_uid')->nullable()->after('calendar_id');
            $table->unique(['household_id', 'ical_uid']);
        });
    }

    public function down(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->dropUnique(['household_id', 'ical_uid']);
            $table->dropColumn('ical_uid');
        });
    }
};
