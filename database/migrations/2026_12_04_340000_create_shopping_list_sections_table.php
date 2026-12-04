<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sections a household adds to one list, alongside the built-in store sections. An item in
     * one keeps its built-in category to fall back on if the section is deleted.
     */
    public function up(): void
    {
        Schema::create('shopping_list_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shopping_list_id')->constrained()->cascadeOnDelete();
            $table->string('name', 64);
            $table->timestamps();
        });

        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->foreignId('section_id')->nullable()->after('category')->constrained('shopping_list_sections')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('section_id');
        });

        Schema::dropIfExists('shopping_list_sections');
    }
};
