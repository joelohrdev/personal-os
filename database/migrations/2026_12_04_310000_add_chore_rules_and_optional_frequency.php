<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Let the AI choose how often a room is cleaned, and keep the lasting preferences people
     * give it ("litter boxes every Friday") so every new week follows them.
     */
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->unsignedTinyInteger('times_per_week')->nullable()->default(null)->change();
        });

        Schema::create('chore_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->string('rule', 200);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('household_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chore_rules');

        Schema::table('rooms', function (Blueprint $table) {
            $table->unsignedTinyInteger('times_per_week')->nullable(false)->default(1)->change();
        });
    }
};
