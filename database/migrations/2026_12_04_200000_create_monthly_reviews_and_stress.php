<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_reviews', function (Blueprint $table) {
            $table->unsignedTinyInteger('stress')->nullable()->after('energy');
        });

        Schema::create('monthly_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('month_start');
            $table->string('status', 16);
            $table->json('answers');
            $table->json('summary')->nullable();
            $table->timestamp('summary_saved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'month_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_reviews');

        Schema::table('daily_reviews', function (Blueprint $table) {
            $table->dropColumn('stress');
        });
    }
};
