<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_priorities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('local_date');
            $table->unsignedTinyInteger('position');
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'local_date', 'position']);
            $table->unique(['user_id', 'local_date', 'task_id']);
        });

        Schema::create('daily_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('local_date');
            $table->string('type', 16);
            $table->string('status', 16);
            $table->unsignedTinyInteger('mood')->nullable();
            $table->unsignedTinyInteger('energy')->nullable();
            $table->unsignedTinyInteger('sleep_quality')->nullable();
            $table->decimal('sleep_hours', 3, 1)->nullable();
            $table->json('answers');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'local_date', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_reviews');
        Schema::dropIfExists('daily_priorities');
    }
};
