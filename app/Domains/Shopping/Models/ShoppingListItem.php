<?php

namespace App\Domains\Shopping\Models;

use App\Domains\Shopping\Enums\ShoppingCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $shopping_list_id
 * @property string $name
 * @property string|null $quantity
 * @property ShoppingCategory $category
 * @property Carbon|null $checked_at
 * @property int|null $added_by
 * @property-read ShoppingList $list
 */
#[Fillable(['name', 'quantity', 'category', 'added_by'])]
class ShoppingListItem extends Model
{
    /**
     * @return BelongsTo<ShoppingList, $this>
     */
    public function list(): BelongsTo
    {
        return $this->belongsTo(ShoppingList::class, 'shopping_list_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'category' => ShoppingCategory::class,
        ];
    }
}
