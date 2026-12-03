<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->string('recurrence_rule')->nullable()->after('notes');
            $table->date('recurrence_until')->nullable()->after('recurrence_rule');
        });

        Schema::create('event_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('calendar_events')->cascadeOnDelete();
            $table->date('occurrence_key');
            $table->boolean('cancelled');
            $table->json('override_data');
            $table->timestamps();

            $table->unique(['event_id', 'occurrence_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_exceptions');

        Schema::table('calendar_events', function (Blueprint $table) {
            $table->dropColumn(['recurrence_rule', 'recurrence_until']);
        });
    }
};
