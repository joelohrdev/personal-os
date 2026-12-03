<?php

namespace App\Domains\Tasks\Actions;

use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CompleteTask
{
    /**
     * Complete a task, or the current occurrence of a recurring task. Each occurrence is
     * recorded once; pass the occurrence the user saw so a repeated request cannot complete
     * the next one.
     */
    public function handle(Task $task, User $actor, ?string $occurrence = null): void
    {
        DB::transaction(function () use ($task, $actor, $occurrence): void {
            $locked = Task::query()->lockForUpdate()->findOrFail($task->id);

            if (! $locked->status->isOpen()) {
                return;
            }

            $recurrence = $locked->recurrence()->first();
            $currentDue = $locked->due_on?->toDateString();
            $key = $recurrence !== null && $currentDue !== null ? $currentDue : (string) Str::ulid();

            if ($recurrence !== null && (($occurrence !== null && $occurrence !== $key) || $locked->completions()->where('occurrence_key', $key)->exists())) {
                return;
            }

            $now = now();
            $locked->completions()->create(['occurrence_key' => $key, 'completed_at' => $now, 'completed_by' => $actor->id]);

            $next = $recurrence !== null && $currentDue !== null ? $recurrence->nextDueAfter($currentDue, $actor->localDate($now)) : null;

            if ($next !== null) {
                $plannedOffset = $locked->scheduled_on === null ? null : (int) CarbonImmutable::parse($currentDue)->diffInDays($locked->scheduled_on->toDateString(), false);

                $locked->forceFill([
                    'due_on' => $next,
                    'scheduled_on' => $plannedOffset === null ? null : CarbonImmutable::parse($next)->addDays($plannedOffset)->toDateString(),
                ])->save();

                return;
            }

            $locked->forceFill(['status' => TaskStatus::Completed, 'completed_at' => $now])->save();
        });

        $task->refresh();
    }
}
