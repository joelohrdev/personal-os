<?php

namespace App\Domains\Identity\Policies;

use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class HouseholdPolicy
{
    /**
     * Households are hidden from non-members, so their IDs cannot be probed.
     */
    public function view(User $user, Household $household): Response
    {
        return $user->roleIn($household) !== null
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Household $household): Response
    {
        return match ($user->roleIn($household)) {
            HouseholdRole::Owner => Response::allow(),
            null => Response::denyAsNotFound(),
            default => Response::deny(),
        };
    }
}
