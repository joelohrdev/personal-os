<?php

namespace App\Domains\Today\Queries;

use App\Domains\Calendar\Models\Dinner;
use App\Domains\Calendar\Queries\CalendarAgenda;
use App\Domains\Chores\Models\ChorePlanItem;
use App\Domains\Finance\Models\Bill;
use App\Domains\Habits\Models\Habit;
use App\Domains\Habits\Queries\HabitStats;
use App\Domains\Household\Models\MaintenanceItem;
use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Reviews\Models\DailyReview;
use App\Domains\Tasks\Enums\TaskView;
use App\Domains\Tasks\Models\DailyPriority;
use App\Domains\Tasks\Models\TaskCompletion;
use App\Domains\Tasks\Queries\TaskList;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Composes the Today page from each domain's own read queries. It stores nothing.
 */
class BuildTodayDashboard
{
    private const array TASK_COLUMNS = ['id', 'title', 'status', 'priority', 'due_on', 'scheduled_on', 'assignee_family_member_id'];

    public function __construct(private TaskList $taskList, private CalendarAgenda $agenda, private HabitStats $habitStats) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(User $user, Household $household): array
    {
        $timezone = $user->displayTimezone();
        $now = CarbonImmutable::now($timezone);
        $today = $now->toDateString();
        $week = $now->addDays(7)->toDateString();

        $entries = collect($this->agenda->between($household, $today, $today, $timezone));
        $todayTasks = $this->taskList->query($household, TaskView::Today, $today);
        $overdue = $this->taskList->query($household, TaskView::Overdue, $today);

        return [
            'today' => $today,
            'period' => match (true) {
                $now->hour < 12 => 'morning',
                $now->hour < 17 => 'afternoon',
                default => 'evening',
            },
            'counts' => [
                'events' => $entries->where('kind', 'event')->count(),
                'openTasks' => (clone $todayTasks)->count(),
                'overdue' => (clone $overdue)->count(),
                'inbox' => InboxItem::query()->forHousehold($household)->whereNull('processed_at')->count(),
                'completedToday' => TaskCompletion::query()
                    ->whereHas('task', fn ($query) => $query->where('household_id', $household->id))
                    ->whereBetween('completed_at', [$now->startOfDay()->utc(), $now->endOfDay()->utc()])
                    ->count(),
            ],
            'priorities' => DailyPriority::query()->whereBelongsTo($user)->where('local_date', $today)
                ->with('task:'.implode(',', self::TASK_COLUMNS))
                ->orderBy('position')
                ->get(['id', 'position', 'task_id']),
            'schedule' => $entries->where('kind', 'event')->values(),
            'dinner' => Dinner::query()->forHousehold($household)->whereDate('served_on', $today)->first()?->only('title', 'notes'),
            'tasks' => $todayTasks->with('assignee:id,name,color')->limit(10)->get(self::TASK_COLUMNS),
            'overdueTasks' => $overdue->limit(5)->get(self::TASK_COLUMNS),
            'upcoming' => collect($this->agenda->between($household, $now->addDay()->toDateString(), $week, $timezone))->take(6)->values(),
            'maintenance' => MaintenanceItem::query()->forHousehold($household)
                ->dueBy($week)
                ->orderByRaw('due_on is null desc')->orderBy('due_on')
                ->limit(5)
                ->get(['id', 'title', 'due_on']),
            'bills' => Bill::query()->forHousehold($household)->active()
                ->where('next_due_on', '<=', $week)
                ->withMax('payments', 'due_on')
                ->orderBy('next_due_on')
                ->get(['id', 'name', 'amount', 'currency', 'next_due_on', 'recurrence_rule', 'autopay'])
                ->map(fn (Bill $bill): array => [...$bill->only('id', 'name', 'amount', 'currency', 'autopay'), 'next_due_on' => $bill->unpaidDueOn()])
                // A payment already covering the due date means there is nothing to pay this week.
                ->filter(fn (array $bill): bool => $bill['next_due_on'] !== null && $bill['next_due_on'] <= $week)
                ->take(5)
                ->values(),
            'habits' => $this->habits($user, $today),
            'chores' => ChorePlanItem::query()
                ->whereHas('plan', fn ($query) => $query->where('household_id', $household->id))
                ->where('day', $today)
                ->orderByRaw('done_at is not null')->orderBy('room_name')
                ->get()
                ->map(fn (ChorePlanItem $item): array => [
                    'id' => $item->id,
                    'room_name' => $item->room_name,
                    'task' => $item->task,
                    'done' => $item->done_at !== null,
                ]),
            'reviews' => DailyReview::query()->whereBelongsTo($user)->where('local_date', $today)->pluck('status', 'type'),
            'reminders' => Reminder::query()->for($user)->unread()->latest('scheduled_at')->limit(5)->get()
                ->map(fn (Reminder $reminder): array => $reminder->present($timezone)),
        ];
    }

    /**
     * Habits expected today, with today's value and, for flexible habits, the week so far.
     *
     * @return list<array<string, mixed>>
     */
    private function habits(User $user, string $today): array
    {
        $habits = Habit::query()->whereBelongsTo($user)->whereNull('archived_at')->orderBy('name')->get();
        $stats = $this->habitStats->handle($habits, $today, 1);

        return array_values($habits
            ->filter(fn (Habit $habit): bool => $habit->isScheduledOn($today))
            ->map(fn (Habit $habit): array => [
                ...$habit->only('id', 'name', 'schedule', 'target', 'unit', 'times_per_week', 'tracks_reading'),
                'today' => $stats[$habit->id]['today'],
                'week' => $stats[$habit->id]['week'],
                'streak' => $stats[$habit->id]['streak'],
            ])
            ->all());
    }
}
