<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Meal planning and recipes are gone; shopping lists stay and no longer point at recipes.
     */
    public function up(): void
    {
        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recipe_id');
        });

        Schema::dropIfExists('meal_plan_entries');
        Schema::dropIfExists('recipes');
    }

    public function down(): void
    {
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('ingredients')->nullable();
            $table->text('instructions')->nullable();
            $table->unsignedSmallInteger('servings')->nullable();
            $table->unsignedSmallInteger('prep_minutes')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['household_id', 'title']);
        });

        Schema::create('meal_plan_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->date('planned_on');
            $table->string('slot', 16);
            $table->foreignId('recipe_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['household_id', 'planned_on']);
        });

        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->foreignId('recipe_id')->nullable()->after('quantity')->constrained()->nullOnDelete();
        });
    }
};
