<?php

namespace App\Domains\Journal\Policies;

use App\Domains\Journal\Models\JournalEntry;
use App\Domains\Journal\Models\LearningItem;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Journal entries and learning notes are private. Anyone but their author gets 404,
 * household owners included.
 */
class PrivateNotePolicy
{
    public function create(User $user): bool
    {
        return $user->currentHousehold() !== null;
    }

    public function view(User $user, JournalEntry|LearningItem $note): Response
    {
        return $note->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, JournalEntry|LearningItem $note): Response
    {
        return $this->view($user, $note);
    }

    public function delete(User $user, JournalEntry|LearningItem $note): Response
    {
        return $this->view($user, $note);
    }
}
