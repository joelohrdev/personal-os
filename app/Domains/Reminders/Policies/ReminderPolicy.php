<?php

namespace App\Domains\Reminders\Policies;

use App\Domains\Reminders\Models\Reminder;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Reminders belong to their recipient. Anyone else gets 404.
 */
class ReminderPolicy
{
    public function update(User $user, Reminder $reminder): Response
    {
        return $reminder->recipient_user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
