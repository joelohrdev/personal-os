<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What the household is having for dinner, one per day, shown on the calendar.
     */
    public function up(): void
    {
        Schema::create('dinners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->date('served_on');
            $table->string('title');
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->unique(['household_id', 'served_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dinners');
    }
};
