<?php

namespace App\Domains\Shopping\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Shopping\Enums\ShoppingCategory;
use Illuminate\Database\Eloquent\Model;

/**
 * The section a household moved an item to, so the same item lands there next time.
 *
 * @property int $id
 * @property int $household_id
 * @property string $item_key
 * @property ShoppingCategory $category
 */
class ShoppingCategoryChoice extends Model
{
    use BelongsToHousehold;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['category' => ShoppingCategory::class];
    }
}
