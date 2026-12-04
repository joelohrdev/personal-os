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
 * @property int|null $section_id A custom section on its list, which takes the place of its category.
 * @property int $position Order within its section, lowest first.
 * @property Carbon|null $checked_at
 * @property int|null $added_by
 * @property-read ShoppingList $list
 */
#[Fillable(['name', 'quantity', 'category', 'section_id', 'position', 'added_by'])]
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
     * @return BelongsTo<ShoppingListSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(ShoppingListSection::class);
    }

    /**
     * The key of the section it shows in: its custom section, or else its category.
     */
    public function sectionKey(): string
    {
        return $this->section_id === null ? $this->category->value : ShoppingListSection::KEY_PREFIX.$this->section_id;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'position' => 'integer',
            'category' => ShoppingCategory::class,
        ];
    }
}
