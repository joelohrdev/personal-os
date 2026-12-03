<?php

namespace App\Domains\Family\Actions;

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\RecurrenceFrequency;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Actions\CreateTask;
use App\Domains\Tasks\Enums\RecurrenceMode;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * A relationship check-in is a repeating task that comes back a set number of days after each one.
 */
class ScheduleCheckIn
{
    public function __construct(private CreateTask $createTask) {}

    public function handle(Household $household, User $owner, FamilyMember $member, int $everyDays): Task
    {
        return DB::transaction(function () use ($household, $owner, $member, $everyDays): Task {
            $task = $this->createTask->handle($household, $owner, [
                'title' => __('Check in with :name', ['name' => $member->name]),
                'status' => TaskStatus::Next,
                'due_on' => CarbonImmutable::parse($owner->localDate())->addDays($everyDays)->toDateString(),
                'assignee_family_member_id' => $member->id,
            ]);

            $task->recurrence()->create([
                'recurrence_rule' => (new RecurrenceRule(RecurrenceFrequency::Daily, $everyDays))->toString(),
                'mode' => RecurrenceMode::AfterCompletion,
                'timezone' => $owner->displayTimezone(),
                'starts_on' => $task->due_on?->toDateString(),
            ]);

            return $task;
        });
    }
}
