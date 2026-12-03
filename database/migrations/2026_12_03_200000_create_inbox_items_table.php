<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbox_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->text('raw_text');
            $table->timestamp('processed_at')->nullable();
            $table->nullableMorphs('target');
            $table->timestamps();

            $table->index(['household_id', 'processed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbox_items');
    }
};
