<?php

use App\Domains\Shopping\Support\ShoppingCategorizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sort shopping items into store sections, and remember where a household moves an item.
     * Items already on lists are sorted by the built-in word list.
     */
    public function up(): void
    {
        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->string('category', 24)->default('other')->after('quantity');
        });

        Schema::create('shopping_category_choices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->restrictOnDelete();
            $table->string('item_key', 255);
            $table->string('category', 24);
            $table->timestamps();

            $table->unique(['household_id', 'item_key']);
        });

        DB::table('shopping_list_items')->select(['id', 'name'])->orderBy('id')->chunkById(500, function ($items): void {
            foreach ($items as $item) {
                DB::table('shopping_list_items')->where('id', $item->id)->update(['category' => ShoppingCategorizer::guess($item->name)->value]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopping_category_choices');

        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
