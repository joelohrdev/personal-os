<?php

namespace App\Domains\Family\Queries;

use App\Domains\Calendar\Queries\CalendarAgenda;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Models\Task;
use App\Domains\Tasks\Models\TaskCompletion;
use Carbon\CarbonImmutable;

/**
 * A person's recent and coming events, tasks and dates, oldest first.
 *
 * @phpstan-type TimelineEntry array{key: string, kind: 'event'|'task'|'completed'|'birthday'|'date'|'holiday', id: int|null, occurrence: string|null, title: string, date: string, time: string|null, category: string|null}
 */
class MemberTimeline
{
    public const int PAST_DAYS = 30;

    public const int FUTURE_DAYS = 60;

    public function __construct(private CalendarAgenda $agenda, private UpcomingDates $upcomingDates) {}

    /**
     * @return list<TimelineEntry>
     */
    public function handle(Household $household, FamilyMember $member, string $today, string $timezone): array
    {
        $from = CarbonImmutable::parse($today)->subDays(self::PAST_DAYS);
        $to = CarbonImmutable::parse($today)->addDays(self::FUTURE_DAYS);
        $entries = [];

        foreach ($this->agenda->between($household, $from->toDateString(), $to->toDateString(), $timezone, memberId: $member->id) as $entry) {
            $entries[] = ['key' => $entry['key'], 'kind' => $entry['kind'], 'id' => $entry['id'], 'occurrence' => $entry['occurrence'], 'title' => $entry['title'], 'date' => $entry['start_date'], 'time' => $entry['start_time'], 'category' => $entry['category']];
        }

        $completions = TaskCompletion::query()
            ->whereHas('task', fn ($query) => $query->where('household_id', $household->id)->where('assignee_family_member_id', $member->id))
            ->where('completed_at', '>=', $from->setTimezone($timezone)->startOfDay()->utc())
            ->with('task:id,title')
            ->get();

        foreach ($completions as $completion) {
            $at = $completion->completed_at->toImmutable()->setTimezone($timezone);
            $entries[] = ['key' => "completed-{$completion->id}", 'kind' => 'completed', 'id' => $completion->task_id, 'occurrence' => null, 'title' => $completion->task->title, 'date' => $at->toDateString(), 'time' => $at->format('H:i'), 'category' => null];
        }

        $planned = Task::query()->forHousehold($household)->open()
            ->where('assignee_family_member_id', $member->id)
            ->whereNull('due_on')
            ->whereBetween('scheduled_on', [$from->toDateString(), $to->toDateString()])
            ->get(['id', 'title', 'scheduled_on']);

        foreach ($planned as $task) {
            $entries[] = ['key' => "task-{$task->id}", 'kind' => 'task', 'id' => $task->id, 'occurrence' => null, 'title' => $task->title, 'date' => (string) $task->scheduled_on?->toDateString(), 'time' => null, 'category' => null];
        }

        foreach ($this->upcomingDates->handle($household, $today, self::FUTURE_DAYS, $member->id) as $date) {
            $entries[] = ['key' => $date['key'], 'kind' => $date['kind'], 'id' => null, 'occurrence' => null, 'title' => $date['title'], 'date' => $date['date'], 'time' => null, 'category' => null];
        }

        usort($entries, fn (array $a, array $b): int => [$a['date'], $a['time'] ?? '', $a['title']] <=> [$b['date'], $b['time'] ?? '', $b['title']]);

        return $entries;
    }
}
