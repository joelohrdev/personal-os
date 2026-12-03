<?php

namespace App\Domains\Identity\Policies;

use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared policy for records owned by a household. Every member may read, the owner and adults
 * may write, and outsiders are told the record does not exist.
 */
class HouseholdRecordPolicy
{
    public function create(User $user): bool
    {
        $household = $user->currentHousehold();

        return $household !== null && $user->roleIn($household)?->canEditRecords() === true;
    }

    public function view(User $user, Model $record): Response
    {
        return $this->role($user, $record) !== null
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Model $record): Response
    {
        $role = $this->role($user, $record);

        return match (true) {
            $role === null => Response::denyAsNotFound(),
            $role->canEditRecords() => Response::allow(),
            default => Response::deny(),
        };
    }

    public function delete(User $user, Model $record): Response
    {
        return $this->update($user, $record);
    }

    private function role(User $user, Model $record): ?HouseholdRole
    {
        $household = Household::query()->whereKey($record->getAttribute('household_id'))->first();

        return $household === null ? null : $user->roleIn($household);
    }
}
