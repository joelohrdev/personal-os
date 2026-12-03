<?php

namespace App\Domains\Tasks\Models;

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Tasks\Enums\RecurrenceMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $task_id
 * @property string $recurrence_rule
 * @property RecurrenceMode $mode
 * @property string $timezone
 * @property Carbon $starts_on
 */
#[Fillable(['recurrence_rule', 'mode', 'timezone', 'starts_on'])]
class TaskRecurrence extends Model
{
    public function rule(): RecurrenceRule
    {
        return RecurrenceRule::parse($this->recurrence_rule);
    }

    /**
     * The next due date after completing the occurrence due on $currentDue on the local date $completedOn.
     * A fixed series skips occurrences that passed while the task was overdue.
     */
    public function nextDueAfter(string $currentDue, string $completedOn): ?string
    {
        return match ($this->mode) {
            RecurrenceMode::Fixed => $this->rule()->nextAfter($this->starts_on->toDateString(), max($currentDue, $completedOn)),
            RecurrenceMode::AfterCompletion => $this->rule()->oneIntervalAfter($completedOn),
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['mode' => RecurrenceMode::class, 'starts_on' => 'date:Y-m-d'];
    }
}
