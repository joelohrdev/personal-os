<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('life_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('color', 7);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['household_id', 'name']);
        });

        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->foreignId('life_area_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('goals')->nullOnDelete();
            $table->string('level', 16);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 16);
            $table->string('progress_mode', 16);
            $table->date('start_on')->nullable();
            $table->date('due_on')->nullable();
            $table->decimal('start_value', 14, 2)->nullable();
            $table->decimal('target_value', 14, 2)->nullable();
            $table->decimal('current_value', 14, 2)->nullable();
            $table->string('unit', 32)->nullable();
            $table->unsignedTinyInteger('progress')->nullable();
            $table->timestamps();

            $table->index(['household_id', 'level', 'status']);
        });

        Schema::create('goal_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goal_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->date('due_on')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('goal_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('value', 14, 2)->nullable();
            $table->unsignedTinyInteger('progress')->nullable();
            $table->string('status', 16)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('recorded_at');

            $table->index(['goal_id', 'recorded_at']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('life_area_id')->nullable()->after('event_id')->constrained()->nullOnDelete();
            $table->foreignId('goal_id')->nullable()->after('life_area_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('goal_id');
            $table->dropConstrainedForeignId('life_area_id');
        });

        Schema::dropIfExists('goal_updates');
        Schema::dropIfExists('goal_milestones');
        Schema::dropIfExists('goals');
        Schema::dropIfExists('life_areas');
    }
};
