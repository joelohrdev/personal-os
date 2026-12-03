<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('color', 9);
            $table->string('timezone', 64);
            $table->timestamps();

            $table->unique(['household_id', 'name']);
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->foreignId('calendar_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->boolean('all_day');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->date('local_start_date');
            $table->date('local_end_date');
            $table->string('timezone', 64);
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['calendar_id', 'starts_at']);
            $table->index(['household_id', 'starts_at']);
            $table->index(['household_id', 'local_start_date']);
        });

        Schema::create('event_family_members', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained('calendar_events')->cascadeOnDelete();
            $table->foreignId('family_member_id')->constrained()->cascadeOnDelete();

            $table->primary(['event_id', 'family_member_id']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->after('parent_id')->constrained('calendar_events')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_id');
        });

        Schema::dropIfExists('event_family_members');
        Schema::dropIfExists('calendar_events');
        Schema::dropIfExists('calendars');
    }
};
