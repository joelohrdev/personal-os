<?php

namespace App\Domains\Tasks\Actions;

use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;

class ReopenTask
{
    /**
     * Return a finished task to the open list. Earlier completions remain as history.
     */
    public function handle(Task $task): void
    {
        if ($task->status->isOpen()) {
            return;
        }

        $task->forceFill([
            'status' => $task->scheduled_on === null ? TaskStatus::Next : TaskStatus::Scheduled,
            'completed_at' => null,
        ])->save();
    }
}
