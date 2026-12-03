<?php

namespace App\Domains\Tasks\Actions;

use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\DailyPriority;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetDailyPriorities
{
    public function __construct(private CreateTask $createTask) {}

    /**
     * Replace the user's priorities for a date, in order. New titles become tasks planned for that date.
     *
     * @param  list<array{task_id?: int|null, title?: string|null}>  $items
     */
    public function handle(User $user, Household $household, string $localDate, array $items): void
    {
        if (count($items) > DailyPriority::LIMIT) {
            throw ValidationException::withMessages(['priorities' => __('Choose at most three priorities.')]);
        }

        DB::transaction(function () use ($user, $household, $localDate, $items): void {
            DailyPriority::query()->whereBelongsTo($user)->where('local_date', $localDate)->delete();

            foreach ($items as $index => $item) {
                $task = isset($item['task_id'])
                    ? Task::query()->forHousehold($household)->whereKey($item['task_id'])->firstOrFail()
                    : $this->createTask->handle($household, $user, [
                        'title' => $item['title'] ?? throw ValidationException::withMessages(["priorities.{$index}.title" => __('Choose a task or name a new one.')]),
                        'status' => TaskStatus::Scheduled,
                        'scheduled_on' => $localDate,
                    ]);

                DailyPriority::query()->create([
                    'user_id' => $user->id,
                    'local_date' => $localDate,
                    'position' => $index + 1,
                    'task_id' => $task->id,
                ]);
            }
        });
    }
}
