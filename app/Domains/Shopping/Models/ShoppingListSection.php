<?php

namespace App\Domains\Shopping\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A section a household added to one list, like "Costco" or "For the party".
 *
 * @property int $id
 * @property int $shopping_list_id
 * @property string $name
 * @property-read ShoppingList $list
 */
#[Fillable(['name'])]
class ShoppingListSection extends Model
{
    /** Prefix that tells a custom section's key apart from a built-in category. */
    public const string KEY_PREFIX = 'section-';

    /**
     * @return BelongsTo<ShoppingList, $this>
     */
    public function list(): BelongsTo
    {
        return $this->belongsTo(ShoppingList::class, 'shopping_list_id');
    }

    /**
     * How the list page and the move and order requests name this section.
     */
    public function key(): string
    {
        return self::KEY_PREFIX.$this->id;
    }
}
