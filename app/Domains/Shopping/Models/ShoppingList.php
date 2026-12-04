<?php

namespace App\Domains\Shopping\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Models\Household;
use App\Domains\Shopping\Policies\ShoppingListPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A list everyone in the household can add to and tick off.
 *
 * @property int $id
 * @property int $household_id
 * @property string $name
 * @property Carbon|null $archived_at
 */
#[Fillable(['name'])]
#[UsePolicy(ShoppingListPolicy::class)]
class ShoppingList extends Model
{
    use BelongsToHousehold;

    public const string DEFAULT_NAME = 'Groceries';

    /**
     * @return HasMany<ShoppingListItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ShoppingListItem::class);
    }

    /**
     * @return HasMany<ShoppingListSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(ShoppingListSection::class);
    }

    /**
     * The household's first open list, created as "Groceries" when there is none.
     */
    public static function defaultFor(Household $household): self
    {
        return self::query()->forHousehold($household)->whereNull('archived_at')->oldest('id')->first()
            ?? self::query()->forceCreate(['household_id' => $household->id, 'name' => self::DEFAULT_NAME]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }
}
