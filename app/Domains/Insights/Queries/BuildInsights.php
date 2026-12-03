<?php

namespace App\Domains\Insights\Queries;

use App\Domains\Calendar\Queries\CalendarAgenda;
use App\Domains\Goals\Models\LifeArea;
use App\Domains\Habits\Enums\HabitSchedule;
use App\Domains\Habits\Models\Habit;
use App\Domains\Habits\Models\HabitLog;
use App\Domains\Identity\Models\Household;
use App\Domains\Insights\Enums\InsightMetric;
use App\Domains\Reviews\Enums\ReviewStatus;
use App\Domains\Reviews\Models\DailyReview;
use App\Domains\Tasks\Models\Task;
use App\Domains\Tasks\Models\TaskCompletion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Plain facts about a range of the user's local days, one block per enabled metric.
 *
 * - Ratings come from completed daily reviews. A day with two reviews counts once, at their average.
 * - Anything that needs data to mean something is null without data; counts are zero.
 * - Calendar time is what was scheduled, not what happened. Overlapping events are split
 *   between them, so no minute is counted twice.
 * - There is deliberately no combined score.
 *
 * @phpstan-type Point array{date: string, value: float|null}
 */
class BuildInsights
{
    /** Ranges longer than this are charted by week instead of by day. */
    public const int DAILY_LIMIT = 92;

    public const int MAX_DAYS = 366;

    /** Key for scheduled time with no life area. Life area IDs start at 1. */
    private const int NO_AREA = 0;

    public function __construct(private CalendarAgenda $agenda) {}

    /**
     * @param  list<InsightMetric>  $metrics
     * @return array<string, mixed>
     */
    public function handle(Household $household, User $user, string $from, string $to, array $metrics): array
    {
        $start = CarbonImmutable::parse($from);
        $end = CarbonImmutable::parse($to);
        $timezone = $user->displayTimezone();
        $joined = CarbonImmutable::parse($user->created_at?->setTimezone($timezone)->toDateString() ?? $from);
        $days = (int) $start->diffInDays($end) + 1;
        $grouping = $days > self::DAILY_LIMIT ? 'week' : 'day';
        $wants = fn (InsightMetric $metric): bool => in_array($metric, $metrics, true);

        $reviews = array_filter([InsightMetric::Mood, InsightMetric::Energy, InsightMetric::Stress, InsightMetric::Sleep], $wants) === []
            ? collect()
            : DailyReview::query()->whereBelongsTo($user)
                ->whereBetween('local_date', [$from, $to])
                ->where('status', ReviewStatus::Completed)
                ->get(['local_date', 'mood', 'energy', 'stress', 'sleep_quality', 'sleep_hours']);

        $insights = [
            'period' => [
                'from' => $from,
                'to' => $to,
                'days' => $days,
                'tracked_days' => max(0, min($days, (int) $joined->max($start)->diffInDays($end, false) + 1)),
                'grouping' => $grouping,
            ],
        ];

        foreach ([InsightMetric::Mood, InsightMetric::Energy, InsightMetric::Stress] as $rating) {
            if ($wants($rating)) {
                $insights[$rating->value] = $this->rating($reviews, $rating->value, $start, $end, $grouping);
            }
        }

        if ($wants(InsightMetric::Sleep)) {
            $insights['sleep'] = [
                'hours' => $this->rating($reviews, 'sleep_hours', $start, $end, $grouping),
                'quality' => $this->rating($reviews, 'sleep_quality', $start, $end, $grouping),
            ];
        }

        if ($wants(InsightMetric::Habits)) {
            $insights['habits'] = $this->habits($user, $start, $end->min(CarbonImmutable::parse($user->localDate())));
        }

        if ($wants(InsightMetric::Tasks)) {
            $insights['tasks'] = $this->tasks($household, $start, $end, $timezone, $grouping);
        }

        if ($wants(InsightMetric::RecurringOverdue)) {
            $insights['recurring_overdue'] = $this->recurringOverdue($household, $user, $start, $end, $timezone);
        }

        if ($wants(InsightMetric::LifeAreas)) {
            $insights['life_areas'] = $this->lifeAreas($household, $from, $to, $timezone);
        }

        return $insights;
    }

    /**
     * @param  Collection<int, DailyReview>  $reviews
     * @return array{average: float|null, days_with_data: int, series: list<Point>}
     */
    private function rating(Collection $reviews, string $column, CarbonImmutable $start, CarbonImmutable $end, string $grouping): array
    {
        $byDay = $reviews
            ->filter(fn (DailyReview $review): bool => $review->getAttribute($column) !== null)
            ->groupBy(fn (DailyReview $review): string => $review->local_date->toDateString())
            ->map(fn (Collection $day): float => (float) $day->avg(fn (DailyReview $review): float => (float) $review->getAttribute($column)));

        $series = [];

        foreach ($this->buckets($start, $end, $grouping) as $bucket => $bucketEnd) {
            $values = $byDay->filter(fn (float $value, string $date): bool => $date >= $bucket && $date <= $bucketEnd);
            $series[] = ['date' => $bucket, 'value' => $values->isEmpty() ? null : round((float) $values->avg(), 1)];
        }

        return [
            'average' => $byDay->isEmpty() ? null : round((float) $byDay->avg(), 1),
            'days_with_data' => $byDay->count(),
            'series' => $series,
        ];
    }

    /**
     * Done against expected for each habit. Chosen-day habits only count their chosen days;
     * flexible weekly habits count full weeks inside the range, at most their weekly target.
     *
     * @return array{done: int, expected: int, list: list<array{id: int, name: string, done: int, expected: int, percent: int|null}>}
     */
    private function habits(User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $habits = $end->lessThan($start) ? collect() : Habit::query()->whereBelongsTo($user)
            ->where('starts_on', '<=', $end->toDateString())
            ->where(fn (Builder $query) => $query->whereNull('archived_at')->orWhere('archived_at', '>=', $start))
            ->with(['logs' => fn ($query) => $query->whereBetween('local_date', [$start->toDateString(), $end->toDateString()])])
            ->orderBy('name')
            ->get();

        $list = array_values($habits->map(function (Habit $habit) use ($start, $end): array {
            $values = $habit->logs->mapWithKeys(fn (HabitLog $log): array => [$log->local_date->toDateString() => $log->value]);

            if ($habit->schedule === HabitSchedule::Weekly) {
                $done = 0;
                $expected = 0;

                for ($week = $start->startOfWeek(CarbonImmutable::MONDAY); $week->lessThanOrEqualTo($end); $week = $week->addWeek()) {
                    $weekEnd = $week->addDays(6);

                    if ($week->lessThan($start) || $weekEnd->greaterThan($end) || $week->toDateString() < $habit->starts_on->toDateString()) {
                        continue;
                    }

                    $target = (int) $habit->times_per_week;
                    $met = $values->filter(fn (string $value, string $date): bool => $date >= $week->toDateString() && $date <= $weekEnd->toDateString() && $habit->isMet($value))->count();
                    $done += min($met, $target);
                    $expected += $target;
                }
            } else {
                $scheduled = collect();

                for ($day = $start; $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
                    if ($habit->isScheduledOn($day->toDateString())) {
                        $scheduled->push($day->toDateString());
                    }
                }

                $expected = $scheduled->count();
                $done = $scheduled->filter(fn (string $date): bool => $habit->isMet($values->get($date)))->count();
            }

            return [
                'id' => $habit->id,
                'name' => $habit->name,
                'done' => $done,
                'expected' => $expected,
                'percent' => $expected === 0 ? null : (int) round($done / $expected * 100),
            ];
        })->all());

        return [
            'done' => array_sum(array_column($list, 'done')),
            'expected' => array_sum(array_column($list, 'expected')),
            'list' => $list,
        ];
    }

    /**
     * @return array{completed: int, added: int, series: list<Point>}
     */
    private function tasks(Household $household, CarbonImmutable $start, CarbonImmutable $end, string $timezone, string $grouping): array
    {
        [$startsAt, $endsAt] = $this->utcBounds($start, $end, $timezone);

        $completedDays = TaskCompletion::query()
            ->whereHas('task', fn (Builder $query) => $query->where('household_id', $household->id))
            ->whereBetween('completed_at', [$startsAt, $endsAt])
            ->pluck('completed_at')
            ->map(fn (mixed $at): string => CarbonImmutable::parse($at)->setTimezone($timezone)->toDateString());

        $series = [];

        foreach ($this->buckets($start, $end, $grouping) as $bucket => $bucketEnd) {
            $series[] = ['date' => $bucket, 'value' => (float) $completedDays->filter(fn (string $date): bool => $date >= $bucket && $date <= $bucketEnd)->count()];
        }

        return [
            'completed' => $completedDays->count(),
            'added' => Task::query()->forHousehold($household)->whereBetween('created_at', [$startsAt, $endsAt])->count(),
            'series' => $series,
        ];
    }

    /**
     * Repeating tasks whose occurrences were finished after the day they were due,
     * and repeating tasks that are overdue now.
     *
     * @return array{list: list<array{id: int, title: string, completed: int, late: int}>, overdue_now: list<array{id: int, title: string, due_on: string}>}
     */
    private function recurringOverdue(Household $household, User $user, CarbonImmutable $start, CarbonImmutable $end, string $timezone): array
    {
        [$startsAt, $endsAt] = $this->utcBounds($start, $end, $timezone);

        $list = TaskCompletion::query()
            ->whereHas('task', fn (Builder $query) => $query->where('household_id', $household->id)->whereHas('recurrence'))
            ->whereBetween('completed_at', [$startsAt, $endsAt])
            ->with('task:id,title')
            ->get(['task_id', 'occurrence_key', 'completed_at'])
            ->groupBy('task_id')
            ->map(fn (Collection $completions): array => [
                'id' => (int) $completions->first()->task_id,
                'title' => $completions->first()->task->title,
                'completed' => $completions->count(),
                'late' => $completions->filter(fn (TaskCompletion $completion): bool => preg_match('/^\d{4}-\d{2}-\d{2}$/', $completion->occurrence_key) === 1
                    && $completion->completed_at->toImmutable()->setTimezone($timezone)->toDateString() > $completion->occurrence_key)->count(),
            ])
            ->filter(fn (array $task): bool => $task['late'] > 0)
            ->sortByDesc('late')
            ->values()
            ->all();

        return [
            'list' => array_values($list),
            'overdue_now' => array_values(Task::query()->forHousehold($household)->open()->whereHas('recurrence')
                ->where('due_on', '<', $user->localDate())
                ->orderBy('due_on')->limit(20)
                ->get(['id', 'title', 'due_on'])
                ->map(fn (Task $task): array => ['id' => $task->id, 'title' => $task->title, 'due_on' => (string) $task->due_on?->toDateString()])
                ->all()),
        ];
    }

    /**
     * Minutes of timed calendar events by life area. An event takes its area from the task it
     * was blocked for (the task's area, else its goal's, else its project's). Where events
     * overlap, each minute is shared equally between them.
     *
     * @return array{total_minutes: int, areas: list<array{id: int|null, name: string, color: string|null, minutes: int}>}
     */
    private function lifeAreas(Household $household, string $from, string $to, string $timezone): array
    {
        $events = array_values(array_filter(
            $this->agenda->between($household, $from, $to, $timezone),
            fn (array $entry): bool => $entry['kind'] === 'event' && ! $entry['all_day'] && $entry['starts_at'] !== null && $entry['ends_at'] !== null,
        ));

        $areaOfEvent = Task::query()->forHousehold($household)
            ->whereIn('event_id', array_unique(array_column($events, 'id')))
            ->with('goal:id,life_area_id', 'project:id,life_area_id')
            ->get(['id', 'event_id', 'life_area_id', 'goal_id', 'project_id'])
            ->mapWithKeys(fn (Task $task): array => [$task->event_id => $task->life_area_id ?? $task->goal->life_area_id ?? $task->project->life_area_id]);

        [$rangeStart, $rangeEnd] = $this->utcBounds(CarbonImmutable::parse($from), CarbonImmutable::parse($to), $timezone);
        $points = [];

        foreach ($events as $index => $event) {
            $eventStart = max(CarbonImmutable::parse((string) $event['starts_at'])->getTimestamp(), $rangeStart->getTimestamp());
            $eventEnd = min(CarbonImmutable::parse((string) $event['ends_at'])->getTimestamp(), $rangeEnd->getTimestamp() + 1);

            if ($eventEnd > $eventStart) {
                $points[] = [$eventStart, 1, $index];
                $points[] = [$eventEnd, -1, $index];
            }
        }

        usort($points, fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        /** @var array<int, float|int> $seconds */
        $seconds = [];
        $active = [];
        $previous = null;

        foreach ($points as [$time, $change, $index]) {
            if ($previous !== null && $active !== [] && $time > $previous) {
                $share = ($time - $previous) / count($active);

                foreach (array_keys($active) as $activeIndex) {
                    $area = (int) $areaOfEvent->get($events[$activeIndex]['id'], self::NO_AREA);
                    $seconds[$area] = ($seconds[$area] ?? 0) + $share;
                }
            }

            if ($change === 1) {
                $active[$index] = true;
            } else {
                unset($active[$index]);
            }

            $previous = $time;
        }

        $areas = LifeArea::query()->forHousehold($household)
            ->whereIn('id', array_keys($seconds))
            ->get(['id', 'name', 'color'])
            ->keyBy('id');

        $rows = collect($seconds)
            ->map(fn (float|int $total, int $area): array => [
                'id' => $area === self::NO_AREA ? null : $area,
                'name' => $area === self::NO_AREA ? 'No life area' : (string) $areas->get($area)?->name,
                'color' => $area === self::NO_AREA ? null : $areas->get($area)?->color,
                'minutes' => (int) round($total / 60),
            ])
            ->sortByDesc('minutes')
            ->values()
            ->all();

        return [
            'total_minutes' => (int) round(array_sum($seconds) / 60),
            'areas' => array_values($rows),
        ];
    }

    /**
     * Bucket start => bucket end, as local dates.
     *
     * @return array<string, string>
     */
    private function buckets(CarbonImmutable $start, CarbonImmutable $end, string $grouping): array
    {
        $buckets = [];

        if ($grouping === 'day') {
            for ($day = $start; $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
                $buckets[$day->toDateString()] = $day->toDateString();
            }

            return $buckets;
        }

        for ($week = $start->startOfWeek(CarbonImmutable::MONDAY); $week->lessThanOrEqualTo($end); $week = $week->addWeek()) {
            $buckets[$week->max($start)->toDateString()] = $week->addDays(6)->min($end)->toDateString();
        }

        return $buckets;
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function utcBounds(CarbonImmutable $start, CarbonImmutable $end, string $timezone): array
    {
        return [
            CarbonImmutable::parse($start->toDateString(), $timezone)->utc(),
            CarbonImmutable::parse($end->addDay()->toDateString(), $timezone)->utc()->subSecond(),
        ];
    }
}
