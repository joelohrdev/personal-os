<?php

namespace App\Domains\Calendar\Queries;

use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Events and task deadlines for a range of the viewer's local days.
 *
 * @phpstan-type Entry array{key: string, kind: 'event'|'task', id: int, title: string, all_day: bool, start_date: string, end_date: string, start_time: string|null, end_time: string|null, color: string|null, calendar: string|null, location: string|null, people: list<string>}
 */
class CalendarAgenda
{
    /**
     * @return list<Entry>
     */
    public function between(Household $household, string $from, string $to, string $timezone, ?int $calendarId = null, ?int $memberId = null): array
    {
        $events = $this->events($household, $from, $to, $timezone, $calendarId, $memberId);
        $deadlines = $calendarId === null ? $this->deadlines($household, $from, $to, $memberId) : [];
        $entries = [...$events, ...$deadlines];

        usort($entries, fn (array $a, array $b): int => [$a['start_date'], ! $a['all_day'], $a['start_time'], $a['title']]
            <=> [$b['start_date'], ! $b['all_day'], $b['start_time'], $b['title']]);

        return $entries;
    }

    /**
     * @return list<Entry>
     */
    private function events(Household $household, string $from, string $to, string $timezone, ?int $calendarId, ?int $memberId): array
    {
        $rangeStart = CarbonImmutable::parse($from, $timezone)->startOfDay()->utc();
        $rangeEnd = CarbonImmutable::parse($to, $timezone)->addDay()->startOfDay()->utc();

        $events = CalendarEvent::query()
            ->forHousehold($household)
            ->with('calendar:id,name,color', 'familyMembers:id,name')
            ->when($calendarId, fn (Builder $query) => $query->where('calendar_id', $calendarId))
            ->when($memberId, fn (Builder $query) => $query->whereHas('familyMembers', fn (Builder $members) => $members->whereKey($memberId)))
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $allDay) => $allDay
                    ->where('all_day', true)
                    ->where('local_start_date', '<=', $to)
                    ->where('local_end_date', '>=', $from))
                ->orWhere(fn (Builder $timed) => $timed
                    ->where('all_day', false)
                    ->where('starts_at', '<', $rangeEnd)
                    ->where(fn (Builder $ends) => $ends->where('ends_at', '>', $rangeStart)->orWhere('starts_at', '>=', $rangeStart))))
            ->get();

        return array_values(array_map(fn (CalendarEvent $event): array => $this->eventEntry($event, $timezone), $events->all()));
    }

    /**
     * @return Entry
     */
    private function eventEntry(CalendarEvent $event, string $timezone): array
    {
        $start = $event->starts_at?->toImmutable()->setTimezone($timezone);
        $end = $event->ends_at?->toImmutable()->setTimezone($timezone);

        // An event ending exactly at midnight does not occupy the following day.
        $lastInstant = $start !== null && $end !== null && $end->greaterThan($start) ? $end->subSecond() : $end;

        return [
            'key' => "event-{$event->id}",
            'kind' => 'event',
            'id' => $event->id,
            'title' => $event->title,
            'all_day' => $event->all_day,
            'start_date' => $start?->toDateString() ?? $event->local_start_date->toDateString(),
            'end_date' => $lastInstant?->toDateString() ?? $event->local_end_date->toDateString(),
            'start_time' => $start?->format('H:i'),
            'end_time' => $end?->format('H:i'),
            'color' => $event->calendar->color,
            'calendar' => $event->calendar->name,
            'location' => $event->location,
            'people' => array_values($event->familyMembers->map(fn ($member): string => $member->name)->all()),
        ];
    }

    /**
     * @return list<Entry>
     */
    private function deadlines(Household $household, string $from, string $to, ?int $memberId): array
    {
        $tasks = Task::query()
            ->forHousehold($household)
            ->open()
            ->with('assignee:id,name')
            ->whereBetween('due_on', [$from, $to])
            ->when($memberId, fn (Builder $query) => $query->where('assignee_family_member_id', $memberId))
            ->get();

        return array_values(array_map(fn (Task $task): array => $this->deadlineEntry($task), $tasks->all()));
    }

    /**
     * @return Entry
     */
    private function deadlineEntry(Task $task): array
    {
        return [
            'key' => "task-{$task->id}",
            'kind' => 'task',
            'id' => $task->id,
            'title' => $task->title,
            'all_day' => true,
            'start_date' => (string) $task->due_on?->toDateString(),
            'end_date' => (string) $task->due_on?->toDateString(),
            'start_time' => null,
            'end_time' => null,
            'color' => null,
            'calendar' => null,
            'location' => null,
            'people' => $task->assignee === null ? [] : [$task->assignee->name],
        ];
    }
}
