<?php

namespace App\Domains\Calendar\Queries;

use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Calendar\Models\EventException;
use App\Domains\Calendar\Support\UsHolidays;
use App\Domains\Family\Queries\UpcomingDates;
use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Events (with recurring occurrences expanded) and task deadlines for a range of the
 * viewer's local days, plus, when asked, family birthdays, other yearly dates and US holidays.
 *
 * @phpstan-type Entry array{key: string, kind: 'event'|'task'|'birthday'|'date'|'holiday', id: int, occurrence: string|null, title: string, category: string|null, all_day: bool, start_date: string, end_date: string, start_time: string|null, end_time: string|null, starts_at: string|null, ends_at: string|null, color: string|null, calendar: string|null, location: string|null, notes: string|null, people: list<string>}
 */
class CalendarAgenda
{
    /** Longest event span, in days, considered when expanding a series into a range. */
    private const int MAX_SPAN_DAYS = 31;

    public function __construct(private UpcomingDates $upcomingDates) {}

    /**
     * @param  bool  $withYearlyDates  add birthdays, other yearly dates and US holidays (pages that list them separately leave this off)
     * @return list<Entry>
     */
    public function between(Household $household, string $from, string $to, string $timezone, ?int $calendarId = null, ?int $memberId = null, bool $withYearlyDates = false): array
    {
        $events = $this->events($household, $from, $to, $timezone, $calendarId, $memberId);
        $deadlines = $calendarId === null ? $this->deadlines($household, $from, $to, $memberId) : [];
        $yearly = $calendarId === null && $withYearlyDates ? $this->yearlyDates($household, $from, $to, $memberId) : [];
        $holidays = $calendarId === null && $withYearlyDates ? $this->holidays($from, $to) : [];
        $entries = [...$events, ...$deadlines, ...$yearly, ...$holidays];

        usort($entries, fn (array $a, array $b): int => [$a['start_date'], ! $a['all_day'], $a['start_time'], $a['title']]
            <=> [$b['start_date'], ! $b['all_day'], $b['start_time'], $b['title']]);

        return $entries;
    }

    /**
     * Timed entries that overlap an interval. Overlaps are warnings, never prevented.
     *
     * @return list<Entry>
     */
    public function overlapping(Household $household, CarbonImmutable $start, CarbonImmutable $end, string $timezone, ?string $ignoreKey = null): array
    {
        $entries = $this->between($household, $start->setTimezone($timezone)->toDateString(), $end->setTimezone($timezone)->toDateString(), $timezone);

        return array_values(array_filter($entries, fn (array $entry): bool => $entry['kind'] === 'event'
            && ! $entry['all_day']
            && $entry['key'] !== $ignoreKey
            && $entry['starts_at'] < $end->utc()->toIso8601String()
            && $entry['ends_at'] > $start->utc()->toIso8601String()));
    }

    /**
     * The first free slot of the given length on a local day, between 08:00 and 21:00.
     *
     * @return string|null HH:MM
     */
    public function firstFreeSlot(Household $household, string $date, int $minutes, string $timezone, ?string $ignoreKey = null): ?string
    {
        $busy = array_filter($this->between($household, $date, $date, $timezone), fn (array $entry): bool => $entry['kind'] === 'event' && ! $entry['all_day'] && $entry['key'] !== $ignoreKey);
        $slot = CarbonImmutable::parse("{$date} 08:00", $timezone);
        $closing = CarbonImmutable::parse("{$date} 21:00", $timezone);

        usort($busy, fn (array $a, array $b): int => $a['starts_at'] <=> $b['starts_at']);

        foreach ($busy as $entry) {
            $busyStart = CarbonImmutable::parse((string) $entry['starts_at']);
            $busyEnd = CarbonImmutable::parse((string) $entry['ends_at']);

            if ($slot->addMinutes($minutes)->lessThanOrEqualTo($busyStart)) {
                break;
            }

            $slot = $busyEnd->greaterThan($slot) ? $busyEnd->setTimezone($timezone) : $slot;
        }

        return $slot->addMinutes($minutes)->lessThanOrEqualTo($closing) ? $slot->format('H:i') : null;
    }

    /**
     * One occurrence of an event (or the event itself) with its exception applied.
     *
     * @return Entry|null null when the occurrence was cancelled
     */
    public function occurrence(CalendarEvent $event, ?string $occurrence, string $timezone): ?array
    {
        $exception = $occurrence === null ? null : $event->exceptions()->where('occurrence_key', $occurrence)->first();

        return $exception?->cancelled ? null : $this->entry($event, $timezone, $occurrence, $exception);
    }

    /**
     * @return list<Entry>
     */
    private function events(Household $household, string $from, string $to, string $timezone, ?int $calendarId, ?int $memberId): array
    {
        $rangeStart = CarbonImmutable::parse($from, $timezone)->startOfDay()->utc();
        $rangeEnd = CarbonImmutable::parse($to, $timezone)->addDay()->startOfDay()->utc();
        $margin = CarbonImmutable::parse($from)->subDays(self::MAX_SPAN_DAYS + 1)->toDateString();

        $events = CalendarEvent::query()
            ->forHousehold($household)
            ->with('calendar:id,name,color', 'familyMembers:id,name')
            ->when($calendarId, fn (Builder $query) => $query->where('calendar_id', $calendarId))
            ->when($memberId, fn (Builder $query) => $query->whereHas('familyMembers', fn (Builder $members) => $members->whereKey($memberId)))
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $series) => $series
                    ->whereNotNull('recurrence_rule')
                    ->where('local_start_date', '<=', CarbonImmutable::parse($to)->addDay()->toDateString())
                    ->where(fn (Builder $until) => $until->whereNull('recurrence_until')->orWhere('recurrence_until', '>=', $margin)))
                ->orWhere(fn (Builder $single) => $single
                    ->whereNull('recurrence_rule')
                    ->where(fn (Builder $dates) => $dates
                        ->where(fn (Builder $allDay) => $allDay
                            ->where('all_day', true)
                            ->where('local_start_date', '<=', $to)
                            ->where('local_end_date', '>=', $from))
                        ->orWhere(fn (Builder $timed) => $timed
                            ->where('all_day', false)
                            ->where('starts_at', '<', $rangeEnd)
                            ->where(fn (Builder $ends) => $ends->where('ends_at', '>', $rangeStart)->orWhere('starts_at', '>=', $rangeStart))))))
            ->get();

        $recurring = $events->whereNotNull('recurrence_rule');
        $exceptions = EventException::query()->whereIn('event_id', $recurring->modelKeys())->get()->groupBy('event_id');
        $entries = [];

        foreach ($events as $event) {
            $rule = $event->recurrence();

            if ($rule === null) {
                $entries[] = $this->entry($event, $timezone);

                continue;
            }

            $byDate = $exceptions->get($event->id, collect())->keyBy('occurrence_key');
            $dates = $rule->occurrences($event->local_start_date->toDateString(), CarbonImmutable::parse($from)->subDays($event->spanDays() + 1)->toDateString(), CarbonImmutable::parse($to)->addDay()->toDateString());

            foreach ($dates as $date) {
                $exception = $byDate->get($date);

                if ($exception?->cancelled) {
                    continue;
                }

                $entry = $this->entry($event, $timezone, $date, $exception);

                if ($entry['start_date'] <= $to && $entry['end_date'] >= $from) {
                    $entries[] = $entry;
                }
            }
        }

        return $entries;
    }

    /**
     * @return Entry
     */
    private function entry(CalendarEvent $event, string $timezone, ?string $occurrence = null, ?EventException $exception = null): array
    {
        $overrides = $exception->override_data ?? [];
        $startDate = $occurrence ?? $event->local_start_date->toDateString();
        $endDate = CarbonImmutable::parse($startDate)->addDays($event->spanDays())->toDateString();
        [$seriesStartTime, $seriesEndTime] = $event->localTimes();

        $start = $end = null;

        if ($occurrence === null && $event->starts_at !== null && $event->ends_at !== null) {
            $start = $event->starts_at->toImmutable()->setTimezone($timezone);
            $end = $event->ends_at->toImmutable()->setTimezone($timezone);
        } elseif (! $event->all_day && $event->starts_at !== null && $event->ends_at !== null) {
            $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', $startDate.' '.($overrides['start_time'] ?? $seriesStartTime), $event->timezone);
            $end = isset($overrides['end_time']) || isset($overrides['start_time'])
                ? CarbonImmutable::createFromFormat('!Y-m-d H:i', $endDate.' '.($overrides['end_time'] ?? $seriesEndTime), $event->timezone)
                : $start?->addSeconds((int) $event->starts_at->diffInSeconds($event->ends_at));
            $start = $start?->setTimezone($timezone);
            $end = $end?->setTimezone($timezone);
        }

        // An event ending exactly at midnight does not occupy the following day.
        $lastInstant = $start !== null && $end !== null && $end->greaterThan($start) ? $end->subSecond() : $end;

        return [
            'key' => $occurrence === null ? "event-{$event->id}" : "event-{$event->id}-{$occurrence}",
            'kind' => 'event',
            'id' => $event->id,
            'occurrence' => $occurrence,
            'title' => $overrides['title'] ?? $event->title,
            'category' => $event->category->value,
            'all_day' => $event->all_day,
            'start_date' => $start?->toDateString() ?? $startDate,
            'end_date' => $lastInstant?->toDateString() ?? $endDate,
            'start_time' => $start?->format('H:i'),
            'end_time' => $end?->format('H:i'),
            'starts_at' => $start?->utc()->toIso8601String(),
            'ends_at' => $end?->utc()->toIso8601String(),
            'color' => $event->color ?? $event->calendar->color,
            'calendar' => $event->calendar->name,
            'location' => array_key_exists('location', $overrides) ? $overrides['location'] : $event->location,
            'notes' => array_key_exists('notes', $overrides) ? $overrides['notes'] : $event->notes,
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
     * Birthdays and yearly dates falling in the range, as all-day entries.
     *
     * @return list<Entry>
     */
    private function yearlyDates(Household $household, string $from, string $to, ?int $memberId): array
    {
        $days = (int) CarbonImmutable::parse($from)->diffInDays(CarbonImmutable::parse($to));

        return array_map(fn (array $date): array => [
            'key' => $date['key'],
            'kind' => $date['kind'],
            'id' => $date['member_id'] ?? 0,
            'occurrence' => null,
            'title' => $date['kind'] === 'birthday' && $date['years'] !== null && $date['years'] > 0
                ? "{$date['title']} ({$date['years']})"
                : $date['title'],
            'category' => null,
            'all_day' => true,
            'start_date' => $date['date'],
            'end_date' => $date['date'],
            'start_time' => null,
            'end_time' => null,
            'starts_at' => null,
            'ends_at' => null,
            'color' => null,
            'calendar' => null,
            'location' => null,
            'notes' => null,
            'people' => $date['member'] === null ? [] : [$date['member']],
        ], $this->upcomingDates->handle($household, $from, $days, $memberId));
    }

    /**
     * US holidays as all-day entries. The category names the holiday so the calendar can show its icon.
     *
     * @return list<Entry>
     */
    private function holidays(string $from, string $to): array
    {
        return array_map(fn (array $holiday): array => [
            'key' => "holiday-{$holiday['key']}-{$holiday['date']}",
            'kind' => 'holiday',
            'id' => 0,
            'occurrence' => null,
            'title' => $holiday['name'],
            'category' => $holiday['key'],
            'all_day' => true,
            'start_date' => $holiday['date'],
            'end_date' => $holiday['date'],
            'start_time' => null,
            'end_time' => null,
            'starts_at' => null,
            'ends_at' => null,
            'color' => null,
            'calendar' => null,
            'location' => null,
            'notes' => null,
            'people' => [],
        ], UsHolidays::between($from, $to));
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
            'occurrence' => null,
            'title' => $task->title,
            'category' => null,
            'all_day' => true,
            'start_date' => (string) $task->due_on?->toDateString(),
            'end_date' => (string) $task->due_on?->toDateString(),
            'start_time' => null,
            'end_time' => null,
            'starts_at' => null,
            'ends_at' => null,
            'color' => null,
            'calendar' => null,
            'location' => null,
            'notes' => null,
            'people' => $task->assignee === null ? [] : [$task->assignee->name],
        ];
    }
}
