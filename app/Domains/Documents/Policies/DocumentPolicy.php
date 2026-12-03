<?php

namespace App\Domains\Documents\Policies;

use App\Domains\Documents\Models\Document;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Like other household records, except a private document is hidden (404) from everyone but the owner.
 */
class DocumentPolicy extends HouseholdRecordPolicy
{
    public function view(User $user, Model $record): Response
    {
        if ($record instanceof Document && $record->is_private) {
            $household = Household::query()->whereKey($record->getAttribute('household_id'))->first();

            return $household !== null && $user->roleIn($household) === HouseholdRole::Owner
                ? Response::allow()
                : Response::denyAsNotFound();
        }

        return parent::view($user, $record);
    }

    public function update(User $user, Model $record): Response
    {
        $view = $this->view($user, $record);

        return $view->denied() ? $view : parent::update($user, $record);
    }
}
