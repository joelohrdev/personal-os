<?php

namespace App\Domains\Reviews\Queries;

use App\Domains\Calendar\Queries\CalendarAgenda;
use App\Domains\Family\Queries\UpcomingDates;
use App\Domains\Goals\Models\GoalUpdate;
use App\Domains\Habits\Enums\HabitSchedule;
use App\Domains\Habits\Models\Habit;
use App\Domains\Habits\Models\HabitLog;
use App\Domains\Household\Models\MaintenanceItem;
use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Projects\Enums\ProjectStatus;
use App\Domains\Projects\Models\Project;
use App\Domains\Projects\Queries\ProjectProgress;
use App\Domains\Reviews\Enums\ReviewStatus;
use App\Domains\Reviews\Enums\ReviewType;
use App\Domains\Reviews\Models\DailyReview;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\DailyPriority;
use App\Domains\Tasks\Models\Task;
use App\Domains\Tasks\Models\TaskCompletion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * A factual look back at one week and ahead at the next, built only from stored records.
 *
 * Counts are zero when nothing happened. Values that need data to mean anything,
 * such as average mood, are null when there is no data, and `tracked_days` says how
 * many days of the week the account existed at all.
 */
class BuildWeeklyReviewSummary
{
    private const array TASK_COLUMNS = ['id', 'title', 'status', 'priority', 'due_on', 'scheduled_on', 'assignee_family_member_id'];

    public function __construct(private CalendarAgenda $agenda, private UpcomingDates $upcomingDates, private ProjectProgress $projectProgress) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(Household $household, User $user, string $weekStart): array
    {
        $timezone = $user->displayTimezone();
        $today = $user->localDate();
        $from = CarbonImmutable::parse($weekStart);
        $to = $from->addDays(6);
        $nextFrom = $from->addWeek();
        $nextTo = $to->addWeek();
        $startsAt = CarbonImmutable::parse($from->toDateString(), $timezone)->utc();
        $endsAt = CarbonImmutable::parse($nextFrom->toDateString(), $timezone)->utc();
        $joined = CarbonImmutable::parse($user->created_at?->setTimezone($timezone)->toDateString() ?? $from->toDateString());

        $completions = TaskCompletion::query()
            ->whereHas('task', fn (Builder $query) => $query->where('household_id', $household->id))
            ->whereBetween('completed_at', [$startsAt, $endsAt->subSecond()])
            ->with('task:id,title')
            ->orderBy('completed_at')
            ->get();

        $priorities = DailyPriority::query()->whereBelongsTo($user)
            ->whereBetween('local_date', [$from->toDateString(), $to->toDateString()])
            ->with('task:id,status')
            ->get(['id', 'local_date', 'task_id']);

        $reviews = DailyReview::query()->whereBelongsTo($user)
            ->whereBetween('local_date', [$from->toDateString(), $to->toDateString()])
            ->where('status', ReviewStatus::Completed)
            ->get(['id', 'type', 'mood', 'energy']);

        $open = fn () => Task::query()->forHousehold($household)->open();

        return [
            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'next_from' => $nextFrom->toDateString(),
                'next_to' => $nextTo->toDateString(),
                'tracked_days' => max(0, min(7, (int) $joined->diffInDays($to, false) + 1)),
            ],
            'tasks' => [
                'completed' => $completions->count(),
                'completed_list' => $completions->take(20)->map(fn (TaskCompletion $completion): array => [
                    'id' => $completion->task_id,
                    'title' => $completion->task->title,
                    'date' => $completion->completed_at->toImmutable()->setTimezone($timezone)->toDateString(),
                ])->values()->all(),
                'added' => Task::query()->forHousehold($household)->whereBetween('created_at', [$startsAt, $endsAt->subSecond()])->count(),
                'overdue' => $open()->where('due_on', '<', $today)->orderBy('due_on')->limit(20)->get(self::TASK_COLUMNS)->all(),
                'waiting' => $open()->where('status', TaskStatus::Waiting)->orderBy('updated_at')->limit(20)->get(self::TASK_COLUMNS)->all(),
                'next_week' => $open()->where(fn (Builder $query) => $query
                    ->whereBetween('due_on', [$nextFrom->toDateString(), $nextTo->toDateString()])
                    ->orWhereBetween('scheduled_on', [$nextFrom->toDateString(), $nextTo->toDateString()]))
                    ->with('assignee:id,name,color')
                    ->orderByRaw('coalesce(scheduled_on, due_on)')
                    ->limit(30)
                    ->get(self::TASK_COLUMNS)
                    ->all(),
            ],
            'inbox' => [
                'captured' => InboxItem::query()->forHousehold($household)->whereBetween('created_at', [$startsAt, $endsAt->subSecond()])->count(),
                'unprocessed' => InboxItem::query()->forHousehold($household)->whereNull('processed_at')->count(),
            ],
            'calendar' => [
                'past' => collect($this->agenda->between($household, $from->toDateString(), $to->toDateString(), $timezone))->where('kind', 'event')->values()->all(),
                'upcoming' => $this->agenda->between($household, $nextFrom->toDateString(), $nextTo->toDateString(), $timezone),
            ],
            'priorities' => [
                'set' => $priorities->count(),
                'completed' => $priorities->filter(fn (DailyPriority $priority): bool => $priority->task->status === TaskStatus::Completed
                    || $completions->contains('task_id', $priority->task_id))->count(),
                'days' => $priorities->pluck('local_date')->map->toDateString()->unique()->count(),
            ],
            'reviews' => [
                'morning' => $reviews->where('type', ReviewType::Morning)->count(),
                'evening' => $reviews->where('type', ReviewType::Evening)->count(),
                'mood' => $this->average($reviews->pluck('mood')->all()),
                'energy' => $this->average($reviews->pluck('energy')->all()),
            ],
            'family' => [
                'dates' => $this->upcomingDates->handle($household, $nextFrom->toDateString(), 13),
            ],
            'maintenance' => MaintenanceItem::query()->forHousehold($household)
                ->dueBy($nextTo->toDateString())
                ->orderByRaw('due_on is null desc')->orderBy('due_on')
                ->limit(10)
                ->get(['id', 'title', 'due_on'])
                ->all(),
            'goals' => [
                'updates' => GoalUpdate::query()
                    ->whereHas('goal', fn (Builder $query) => $query->where('household_id', $household->id))
                    ->whereBetween('recorded_at', [$startsAt, $endsAt->subSecond()])
                    ->count(),
            ],
            'projects' => $this->activeProjects($household),
            'habits' => $this->habits($user, $from),
        ];
    }

    /**
     * How often each habit was done in the week, against how often it was expected.
     * Extra days beyond a chosen-day schedule are not counted, matching adherence.
     *
     * @return list<array{id: int, name: string, done: int, expected: int}>
     */
    private function habits(User $user, CarbonImmutable $from): array
    {
        $to = $from->addDays(6)->toDateString();
        $habits = Habit::query()->whereBelongsTo($user)
            ->where('starts_on', '<=', $to)
            ->where(fn (Builder $query) => $query->whereNull('archived_at')->orWhere('archived_at', '>=', $from))
            ->with(['logs' => fn ($query) => $query->whereBetween('local_date', [$from->toDateString(), $to])])
            ->orderBy('name')
            ->get();

        return array_values($habits->map(function (Habit $habit) use ($from): array {
            $days = collect(range(0, 6))->map(fn (int $offset): string => $from->addDays($offset)->toDateString());
            $values = $habit->logs->mapWithKeys(fn (HabitLog $log): array => [$log->local_date->toDateString() => $log->value]);

            return [
                'id' => $habit->id,
                'name' => $habit->name,
                'done' => $days->filter(fn (string $day): bool => $habit->isScheduledOn($day) && $habit->isMet($values->get($day)))->count(),
                'expected' => $habit->schedule === HabitSchedule::Weekly
                    ? (int) $habit->times_per_week
                    : $days->filter(fn (string $day): bool => $habit->isScheduledOn($day))->count(),
            ];
        })->all());
    }

    /**
     * Active projects with their next action, so stalled ones stand out.
     *
     * @return list<array{id: int, title: string, next_action: string|null, tasks_percent: int|null}>
     */
    private function activeProjects(Household $household): array
    {
        $projects = Project::query()->forHousehold($household)->where('status', ProjectStatus::Active)->orderBy('title')->get(['id', 'title']);
        $progress = $this->projectProgress->handle(array_values($projects->map(fn (Project $project): int => $project->id)->all()));

        return array_values($projects->map(fn (Project $project): array => [
            'id' => $project->id,
            'title' => $project->title,
            'next_action' => $progress[$project->id]['next_action']['title'] ?? null,
            'tasks_percent' => $progress[$project->id]['tasks']['percent'],
        ])->all());
    }

    /**
     * @param  array<int, int|null>  $values
     */
    private function average(array $values): ?float
    {
        $rated = array_filter($values, fn (?int $value): bool => $value !== null);

        return $rated === [] ? null : round(array_sum($rated) / count($rated), 1);
    }
}
