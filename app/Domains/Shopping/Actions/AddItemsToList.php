<?php

namespace App\Domains\Shopping\Actions;

use App\Domains\Identity\Models\Household;
use App\Domains\Shopping\Models\ShoppingList;
use App\Domains\Shopping\Support\ShoppingCategorizer;
use App\Models\User;

/**
 * Put names on a list, skipping any already there and not yet ticked off (ignoring case).
 * Each item goes straight into its store section, at the end.
 */
class AddItemsToList
{
    public function __construct(private ShoppingCategorizer $categorizer) {}

    /**
     * @param  list<string>  $names
     * @return int how many were added
     */
    public function handle(ShoppingList $list, User $user, array $names): int
    {
        $open = $list->items()->whereNull('checked_at')->pluck('name')
            ->map(fn (string $name): string => mb_strtolower($name))
            ->all();
        $household = Household::query()->findOrFail($list->household_id);
        $position = (int) $list->items()->max('position');
        $added = 0;

        foreach ($names as $name) {
            $name = mb_substr(trim($name), 0, 255);
            $key = mb_strtolower($name);

            if ($name === '' || in_array($key, $open, true)) {
                continue;
            }

            $list->items()->create(['name' => $name, 'category' => $this->categorizer->categorize($household, $name), 'position' => ++$position, 'added_by' => $user->id]);
            $open[] = $key;
            $added++;
        }

        return $added;
    }
}
