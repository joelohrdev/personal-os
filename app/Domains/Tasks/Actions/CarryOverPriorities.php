<?php

namespace App\Domains\Tasks\Actions;

use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\DailyPriority;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CarryOverPriorities
{
    /**
     * Plan the chosen unfinished priorities for the next day and keep them as priorities while slots remain.
     *
     * @param  list<int>  $taskIds
     * @return int the number of tasks moved
     */
    public function handle(User $user, string $localDate, array $taskIds): int
    {
        $tomorrow = CarbonImmutable::parse($localDate)->addDay()->toDateString();

        return DB::transaction(function () use ($user, $localDate, $taskIds, $tomorrow): int {
            $priorities = DailyPriority::query()->whereBelongsTo($user)
                ->where('local_date', $localDate)
                ->whereIn('task_id', $taskIds)
                ->with('task')
                ->orderBy('position')
                ->get();

            $taken = DailyPriority::query()->whereBelongsTo($user)->where('local_date', $tomorrow)->lockForUpdate()->pluck('position', 'task_id');
            $free = array_values(array_diff(range(1, DailyPriority::LIMIT), $taken->all()));
            $moved = 0;

            foreach ($priorities as $priority) {
                $task = $priority->task;

                if (! $task->status->isOpen()) {
                    continue;
                }

                $task->forceFill([
                    'scheduled_on' => $tomorrow,
                    'status' => in_array($task->status, [TaskStatus::Inbox, TaskStatus::Next], true) ? TaskStatus::Scheduled : $task->status,
                ])->save();
                $moved++;

                if (! $taken->has($task->id) && $free !== []) {
                    DailyPriority::query()->create([
                        'user_id' => $user->id,
                        'local_date' => $tomorrow,
                        'position' => array_shift($free),
                        'task_id' => $task->id,
                    ]);
                }
            }

            return $moved;
        });
    }
}
