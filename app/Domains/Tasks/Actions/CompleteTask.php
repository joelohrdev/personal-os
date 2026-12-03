<?php

namespace App\Domains\Tasks\Actions;

use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CompleteTask
{
    /**
     * Complete a task once. Repeating the call does not add history.
     */
    public function handle(Task $task, User $actor): void
    {
        DB::transaction(function () use ($task, $actor): void {
            $locked = Task::query()->lockForUpdate()->findOrFail($task->id);

            if (! $locked->status->isOpen()) {
                return;
            }

            $now = now();
            $locked->forceFill(['status' => TaskStatus::Completed, 'completed_at' => $now])->save();
            $locked->completions()->create([
                'occurrence_key' => (string) Str::ulid(),
                'completed_at' => $now,
                'completed_by' => $actor->id,
            ]);
        });

        $task->refresh();
    }
}
