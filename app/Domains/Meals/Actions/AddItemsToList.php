<?php

namespace App\Domains\Meals\Actions;

use App\Domains\Meals\Models\ShoppingList;
use App\Models\User;

/**
 * Put names on a list, skipping any already there and not yet ticked off (ignoring case).
 */
class AddItemsToList
{
    /**
     * @param  list<string>  $names
     * @return int how many were added
     */
    public function handle(ShoppingList $list, User $user, array $names, ?int $recipeId = null): int
    {
        $open = $list->items()->whereNull('checked_at')->pluck('name')
            ->map(fn (string $name): string => mb_strtolower($name))
            ->all();
        $added = 0;

        foreach ($names as $name) {
            $name = mb_substr(trim($name), 0, 255);
            $key = mb_strtolower($name);

            if ($name === '' || in_array($key, $open, true)) {
                continue;
            }

            $list->items()->create(['name' => $name, 'recipe_id' => $recipeId, 'added_by' => $user->id]);
            $open[] = $key;
            $added++;
        }

        return $added;
    }
}
