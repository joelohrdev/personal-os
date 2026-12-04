<?php

namespace App\Domains\Shopping\Policies;

use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Shopping\Models\ShoppingList;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Shopping lists are shared: every household member can add, tick off and create lists.
 * Only the owner deletes a list. Outsiders are told the list does not exist.
 */
class ShoppingListPolicy
{
    public function create(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    public function view(User $user, ShoppingList $list): Response
    {
        return $this->role($user, $list) !== null ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, ShoppingList $list): Response
    {
        return $this->view($user, $list);
    }

    public function delete(User $user, ShoppingList $list): Response
    {
        return match ($this->role($user, $list)) {
            HouseholdRole::Owner => Response::allow(),
            null => Response::denyAsNotFound(),
            default => Response::deny(),
        };
    }

    private function role(User $user, ShoppingList $list): ?HouseholdRole
    {
        $household = Household::query()->whereKey($list->household_id)->first();

        return $household === null ? null : $user->roleIn($household);
    }
}
