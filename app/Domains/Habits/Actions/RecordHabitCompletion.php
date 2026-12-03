<?php

namespace App\Domains\Habits\Actions;

use App\Domains\Habits\Models\Habit;
use App\Domains\Habits\Models\HabitLog;

class RecordHabitCompletion
{
    /**
     * Record a day's value. There is one log per habit and day, so recording again replaces it.
     * Without a value the day is marked as meeting the target.
     */
    public function handle(Habit $habit, string $date, ?string $value = null, ?string $notes = null): HabitLog
    {
        HabitLog::query()->upsert(
            [['habit_id' => $habit->id, 'local_date' => $date, 'value' => $value ?? $habit->target, 'notes' => $notes, 'created_at' => now(), 'updated_at' => now()]],
            ['habit_id', 'local_date'],
            ['value', 'notes', 'updated_at'],
        );

        return $habit->logs()->where('local_date', $date)->sole();
    }
}
