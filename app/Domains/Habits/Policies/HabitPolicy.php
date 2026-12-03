<?php

namespace App\Domains\Habits\Policies;

use App\Domains\Habits\Models\Habit;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Habits are personal. Anyone but their owner gets 404.
 */
class HabitPolicy
{
    public function create(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    public function view(User $user, Habit $habit): Response
    {
        return $habit->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, Habit $habit): Response
    {
        return $this->view($user, $habit);
    }

    public function delete(User $user, Habit $habit): Response
    {
        return $this->view($user, $habit);
    }
}
