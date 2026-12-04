<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rooms the household keeps clean, and a weekly plan of what to clean each day.
     */
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('tasks', 500)->nullable();
            $table->unsignedTinyInteger('times_per_week')->default(1);
            $table->unsignedSmallInteger('minutes')->nullable();
            $table->timestamps();

            $table->index(['household_id', 'name']);
        });

        Schema::create('chore_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->date('week_start');
            $table->string('source', 16);
            $table->string('summary', 1000)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['household_id', 'week_start']);
        });

        Schema::create('chore_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chore_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('room_name', 100);
            $table->date('day');
            $table->string('task', 255);
            $table->timestamp('done_at')->nullable();
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['chore_plan_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chore_plan_items');
        Schema::dropIfExists('chore_plans');
        Schema::dropIfExists('rooms');
    }
};
