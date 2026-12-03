<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->foreignId('recipient_user_id')->constrained('users')->cascadeOnDelete();
            $table->morphs('subject');
            $table->string('title');
            $table->dateTime('scheduled_at');
            $table->string('channel', 16);
            $table->string('status', 16);
            $table->ulid('claim_token')->nullable();
            $table->dateTime('claimed_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->string('deduplication_key')->unique();
            $table->timestamps();

            $table->index(['status', 'scheduled_at']);
            $table->index(['recipient_user_id', 'status', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
