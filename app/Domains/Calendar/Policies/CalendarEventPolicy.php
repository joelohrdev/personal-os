<?php

namespace App\Domains\Calendar\Policies;

use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Events synced from a subscription mirror the provider and are read-only here: edits would be
 * overwritten by the next sync, and nothing is ever written back.
 */
class CalendarEventPolicy extends HouseholdRecordPolicy
{
    public function update(User $user, Model $record): Response
    {
        $response = parent::update($user, $record);

        if ($response->allowed() && $record instanceof CalendarEvent && $record->subscription_id !== null) {
            return Response::deny(__('This event comes from a subscribed calendar. Change it there.'));
        }

        return $response;
    }
}
