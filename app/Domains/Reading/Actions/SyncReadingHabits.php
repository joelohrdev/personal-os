<?php

namespace App\Domains\Reading\Actions;

use App\Domains\Habits\Models\Habit;
use App\Domains\Habits\Models\HabitLog;
use App\Domains\Reading\Models\Book;
use App\Domains\Reading\Models\ReadingSession;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Keeps habits that count reading in step with Books: each day's log is the minutes the reader
 * saved that day, and a day with no reading has no log.
 */
class SyncReadingHabits
{
    /**
     * @param  iterable<string>  $dates  YYYY-MM-DD local days whose reading time changed
     */
    public function handle(User $user, iterable $dates): void
    {
        $habits = Habit::query()->whereBelongsTo($user)->where('tracks_reading', true)->whereNull('archived_at')->get();
        $dates = collect($dates)->unique()->values();

        if ($habits->isEmpty() || $dates->isEmpty()) {
            return;
        }

        $minutes = $this->minutesByDay($user, $dates);

        foreach ($habits as $habit) {
            foreach ($dates as $date) {
                if ($date < $habit->starts_on->toDateString()) {
                    continue;
                }

                $this->record($habit, $date, $minutes[$date] ?? 0);
            }
        }
    }

    /**
     * Bring one habit up to date with every day the reader has saved time since it started.
     */
    public function backfill(Habit $habit): void
    {
        if (! $habit->tracks_reading) {
            return;
        }

        $dates = ReadingSession::query()
            ->whereIn('book_id', Book::query()->whereBelongsTo($habit->user)->select('id'))
            ->where('read_on', '>=', $habit->starts_on->toDateString())
            ->distinct()
            ->pluck('read_on')
            ->map(fn (mixed $date): string => substr((string) $date, 0, 10));

        $this->handle($habit->user, $dates);
    }

    /**
     * @param  Collection<int, string>  $dates
     * @return array<string, int>
     */
    private function minutesByDay(User $user, Collection $dates): array
    {
        return ReadingSession::query()
            ->whereIn('book_id', Book::query()->whereBelongsTo($user)->select('id'))
            ->whereIn('read_on', $dates->all())
            ->groupBy('read_on')
            ->selectRaw('read_on, sum(minutes) as total')
            ->get()
            ->mapWithKeys(fn (ReadingSession $day): array => [$day->read_on->toDateString() => (int) $day->getAttribute('total')])
            ->all();
    }

    private function record(Habit $habit, string $date, int $minutes): void
    {
        if ($minutes === 0) {
            $habit->logs()->where('local_date', $date)->delete();

            return;
        }

        HabitLog::query()->upsert(
            [['habit_id' => $habit->id, 'local_date' => $date, 'value' => $minutes, 'created_at' => now(), 'updated_at' => now()]],
            ['habit_id', 'local_date'],
            ['value', 'updated_at'],
        );
    }
}
