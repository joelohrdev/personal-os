<?php

namespace App\Domains\Habits\Queries;

use App\Domains\Habits\Enums\HabitSchedule;
use App\Domains\Habits\Models\Habit;
use App\Domains\Habits\Models\HabitLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Streaks, adherence and recent days for habits, from their logs.
 *
 * - A day is done when its value reaches the target.
 * - Today never breaks a streak: it only adds to it once done.
 * - Adherence covers the last 28 days, or the last 4 full weeks for flexible weekly habits.
 *   It is null when there is nothing to measure yet, for example a habit started today.
 *
 * @phpstan-type Day array{date: string, scheduled: bool, value: string|null, done: bool}
 * @phpstan-type Stats array{today: Day, week: array{done: int, target: int}|null, streak: int, adherence: int|null, days: list<Day>}
 */
class HabitStats
{
    public const int WINDOW_DAYS = 28;

    /**
     * @param  Collection<int, Habit>  $habits
     * @return array<int, Stats>
     */
    public function handle(Collection $habits, string $today, int $days = 14): array
    {
        $from = CarbonImmutable::parse($today)->subDays(max($days, self::WINDOW_DAYS + 7) + 400);
        $logs = HabitLog::query()->whereIn('habit_id', $habits->pluck('id'))
            ->where('local_date', '>=', $from->toDateString())
            ->get(['habit_id', 'local_date', 'value'])
            ->groupBy('habit_id')
            ->map(fn (Collection $logs): array => $logs->mapWithKeys(fn (HabitLog $log): array => [$log->local_date->toDateString() => $log->value])->all());

        $stats = [];

        foreach ($habits as $habit) {
            $stats[$habit->id] = $this->stats($habit, $logs->get($habit->id, []), CarbonImmutable::parse($today), $days);
        }

        return $stats;
    }

    /**
     * @param  array<string, string>  $values
     * @return Stats
     */
    private function stats(Habit $habit, array $values, CarbonImmutable $today, int $days): array
    {
        $day = fn (CarbonImmutable $date): array => [
            'date' => $date->toDateString(),
            'scheduled' => $habit->isScheduledOn($date->toDateString()),
            'value' => $values[$date->toDateString()] ?? null,
            'done' => $habit->isMet($values[$date->toDateString()] ?? null),
        ];

        $recent = [];

        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $recent[] = $day($today->subDays($offset));
        }

        return [
            'today' => $day($today),
            'week' => $habit->schedule === HabitSchedule::Weekly ? ['done' => $this->doneInWeek($habit, $values, $today), 'target' => (int) $habit->times_per_week] : null,
            'streak' => $habit->schedule === HabitSchedule::Weekly ? $this->weeklyStreak($habit, $values, $today) : $this->dailyStreak($habit, $values, $today),
            'adherence' => $habit->schedule === HabitSchedule::Weekly ? $this->weeklyAdherence($habit, $values, $today) : $this->dailyAdherence($habit, $values, $today),
            'days' => $recent,
        ];
    }

    /**
     * @param  array<string, string>  $values
     */
    private function dailyStreak(Habit $habit, array $values, CarbonImmutable $today): int
    {
        $streak = $habit->isMet($values[$today->toDateString()] ?? null) ? 1 : 0;
        $start = $habit->starts_on->toDateString();

        for ($date = $today->subDay(); $date->toDateString() >= $start; $date = $date->subDay()) {
            if (! $habit->isScheduledOn($date->toDateString())) {
                continue;
            }

            if (! $habit->isMet($values[$date->toDateString()] ?? null)) {
                break;
            }

            $streak++;
        }

        return $streak;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function dailyAdherence(Habit $habit, array $values, CarbonImmutable $today): ?int
    {
        $scheduled = 0;
        $done = 0;

        for ($offset = self::WINDOW_DAYS - 1; $offset >= 0; $offset--) {
            $date = $today->subDays($offset)->toDateString();
            $met = $habit->isMet($values[$date] ?? null);

            if (! $habit->isScheduledOn($date) || ($offset === 0 && ! $met)) {
                continue;
            }

            $scheduled++;
            $done += $met ? 1 : 0;
        }

        return $scheduled === 0 ? null : (int) round($done / $scheduled * 100);
    }

    /**
     * @param  array<string, string>  $values
     */
    private function doneInWeek(Habit $habit, array $values, CarbonImmutable $dayInWeek): int
    {
        $monday = $dayInWeek->startOfWeek(CarbonImmutable::MONDAY);
        $done = 0;

        for ($offset = 0; $offset < 7; $offset++) {
            $done += $habit->isMet($values[$monday->addDays($offset)->toDateString()] ?? null) ? 1 : 0;
        }

        return $done;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function weeklyStreak(Habit $habit, array $values, CarbonImmutable $today): int
    {
        $target = max(1, (int) $habit->times_per_week);
        $streak = $this->doneInWeek($habit, $values, $today) >= $target ? 1 : 0;

        for ($week = $today->subWeek(); $week->endOfWeek(CarbonImmutable::SUNDAY)->toDateString() >= $habit->starts_on->toDateString(); $week = $week->subWeek()) {
            if ($this->doneInWeek($habit, $values, $week) < $target) {
                break;
            }

            $streak++;
        }

        return $streak;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function weeklyAdherence(Habit $habit, array $values, CarbonImmutable $today): ?int
    {
        $target = max(1, (int) $habit->times_per_week);
        $weeks = 0;
        $met = 0;

        for ($offset = 1; $offset <= self::WINDOW_DAYS / 7; $offset++) {
            $week = $today->subWeeks($offset);

            if ($week->startOfWeek(CarbonImmutable::MONDAY)->toDateString() < $habit->starts_on->toDateString()) {
                break;
            }

            $weeks++;
            $met += min($target, $this->doneInWeek($habit, $values, $week));
        }

        return $weeks === 0 ? null : (int) round($met / ($weeks * $target) * 100);
    }
}
