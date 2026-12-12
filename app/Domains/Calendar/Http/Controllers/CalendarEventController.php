<?php

namespace App\Domains\Calendar\Http\Controllers;

use App\Domains\Calendar\Actions\SaveCalendarEvent;
use App\Domains\Calendar\Actions\UpdateEventOccurrence;
use App\Domains\Calendar\Enums\CalendarView;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Http\Requests\CalendarEventRequest;
use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Calendar\Models\Dinner;
use App\Domains\Calendar\Queries\CalendarAgenda;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Identity\Models\Household;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class CalendarEventController extends Controller
{
    public function index(Request $request, CalendarAgenda $agenda): Response
    {
        $household = $this->household($request);
        $view = CalendarView::tryFrom($request->string('view')->toString()) ?? CalendarView::Month;
        $today = $request->user()->localDate();
        $anchor = CarbonImmutable::parse($this->requestedDate($request) ?? $today);
        [$from, $to] = $view->range($anchor);
        $calendarId = $request->integer('calendar') ?: null;
        $memberId = $request->integer('member') ?: null;

        return Inertia::render('calendar/index', [
            'view' => $view->value,
            'views' => array_column(CalendarView::cases(), 'value'),
            'date' => $anchor->toDateString(),
            'today' => $today,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'previous' => $view->step($anchor, -1)->toDateString(),
            'next' => $view->step($anchor, 1)->toDateString(),
            'timezone' => $request->user()->displayTimezone(),
            'entries' => $agenda->between($household, $from->toDateString(), $to->toDateString(), $request->user()->displayTimezone(), $calendarId, $memberId, withYearlyDates: true),
            'dinners' => Dinner::query()->forHousehold($household)
                ->whereBetween('served_on', [$from->toDateString(), $to->toDateString()])
                ->get(['served_on', 'title', 'notes'])
                ->mapWithKeys(fn (Dinner $dinner): array => [$dinner->served_on->toDateString() => $dinner->only('title', 'notes')]),
            'filters' => ['calendar' => $calendarId, 'member' => $memberId],
            ...$this->choices($household),
            'canManage' => $request->user()->can('create', CalendarEvent::class),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', CalendarEvent::class);

        return Inertia::render('calendar/create', [
            'date' => $this->requestedDate($request) ?? $request->user()->localDate(),
            'timezone' => $request->user()->displayTimezone(),
            'timezones' => timezone_identifiers_list(),
            'categories' => array_column(EventCategory::cases(), 'value'),
            ...$this->choices($this->household($request)),
        ]);
    }

    public function store(CalendarEventRequest $request, SaveCalendarEvent $saveCalendarEvent, CalendarAgenda $agenda): RedirectResponse
    {
        Gate::authorize('create', CalendarEvent::class);

        $event = $saveCalendarEvent->handle($request->household(), $request->details());

        $this->flashSaved(__('Event added.'), $event, null, $request->user(), $agenda);

        return to_route('calendar.index', ['date' => $event->local_start_date->toDateString()]);
    }

    public function show(Request $request, CalendarEvent $event, CalendarAgenda $agenda): Response
    {
        Gate::authorize('view', $event);

        $household = $this->household($request);
        $occurrence = $this->occurrenceOf($event, $request->query('occurrence'));
        $entry = $agenda->occurrence($event, $occurrence, $event->timezone) ?? abort(404);
        $rule = $event->recurrence();
        $user = $request->user();

        return Inertia::render('calendar/show', [
            'event' => [
                ...$event->only('id', 'calendar_id', 'all_day', 'timezone', 'notes', 'color'),
                'category' => $event->category->value,
                'title' => $entry['title'],
                'location' => $entry['location'],
                'start_date' => $entry['start_date'],
                'end_date' => CarbonImmutable::parse($entry['start_date'])->addDays($event->spanDays())->toDateString(),
                'start_time' => $entry['start_time'],
                'end_time' => $entry['end_time'],
                'family_member_ids' => $event->familyMembers()->pluck('family_members.id'),
                'repeat' => $rule?->frequency->value,
                'repeat_interval' => $rule?->interval,
                'repeat_weekdays' => $rule->weekdays ?? [],
                'repeat_until' => $rule?->until,
                'repeat_count' => $rule?->count,
            ],
            'occurrence' => $occurrence,
            'overlaps' => $this->overlaps($household, $entry, $user, $agenda),
            'freeSlot' => $entry['starts_at'] === null ? null : $agenda->firstFreeSlot(
                $household,
                CarbonImmutable::parse($entry['starts_at'])->setTimezone($user->displayTimezone())->toDateString(),
                (int) CarbonImmutable::parse($entry['starts_at'])->diffInMinutes(CarbonImmutable::parse((string) $entry['ends_at'])),
                $user->displayTimezone(),
                $entry['key'],
            ),
            'tasks' => $event->tasks()->whereNull('archived_at')->orderBy('id')->get(['id', 'title', 'status']),
            'timezones' => timezone_identifiers_list(),
            'categories' => array_column(EventCategory::cases(), 'value'),
            ...$this->choices($household),
            'reminders' => Reminder::query()->for($user)->whereMorphedTo('subject', $event)
                ->whereIn('status', [ReminderStatus::Pending, ReminderStatus::Queued, ReminderStatus::Sent])
                ->orderBy('scheduled_at')->limit(20)->get()
                ->map(fn (Reminder $reminder): array => $reminder->present($user->displayTimezone())),
            'reminderPresets' => $this->reminderPresets($entry, $user),
            'canManage' => $user->can('update', $event),
        ]);
    }

    public function update(CalendarEventRequest $request, CalendarEvent $event, SaveCalendarEvent $saveCalendarEvent, UpdateEventOccurrence $updateEventOccurrence, CalendarAgenda $agenda): RedirectResponse
    {
        Gate::authorize('update', $event);

        if ($request->editsOneOccurrence()) {
            $occurrence = $this->occurrenceOf($event, $request->input('occurrence')) ?? abort(404);
            $updateEventOccurrence->handle($event, $occurrence, $request->details());
            $this->flashSaved(__('Occurrence saved.'), $event, $occurrence, $request->user(), $agenda);

            return to_route('calendar.events.show', [$event, 'occurrence' => $occurrence]);
        }

        $saveCalendarEvent->handle($request->household(), $request->details(), $event);
        $this->flashSaved(__('Event saved.'), $event, null, $request->user(), $agenda);

        return to_route('calendar.events.show', $event);
    }

    public function destroy(CalendarEvent $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $date = $event->local_start_date->toDateString();
        $event->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Event deleted.')]);

        return to_route('calendar.index', ['date' => $date]);
    }

    public function cancelOccurrence(CalendarEvent $event, string $occurrence, UpdateEventOccurrence $updateEventOccurrence): RedirectResponse
    {
        Gate::authorize('update', $event);

        $updateEventOccurrence->cancel($event, $this->occurrenceOf($event, $occurrence) ?? abort(404));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Occurrence removed from the series.')]);

        return to_route('calendar.index', ['date' => $occurrence]);
    }

    /**
     * A date is only an occurrence if the series produces it.
     */
    private function occurrenceOf(CalendarEvent $event, mixed $date): ?string
    {
        $rule = $event->recurrence();

        if ($rule === null || ! is_string($date) || ! Validator::make(['date' => $date], ['date' => 'date_format:Y-m-d'])->passes()) {
            return $rule === null ? null : $event->local_start_date->toDateString();
        }

        return $rule->includes($event->local_start_date->toDateString(), $date) ? $date : abort(404);
    }

    private function flashSaved(string $message, CalendarEvent $event, ?string $occurrence, User $user, CalendarAgenda $agenda): void
    {
        $entry = $agenda->occurrence($event->refresh(), $occurrence ?? ($event->recurrence() ? $event->local_start_date->toDateString() : null), $user->displayTimezone());
        $overlaps = $entry === null ? [] : $this->overlaps($this->householdOf($event), $entry, $user, $agenda);

        Inertia::flash('toast', $overlaps === []
            ? ['type' => 'success', 'message' => $message]
            : ['type' => 'warning', 'message' => __(':message It overlaps with :titles.', ['message' => $message, 'titles' => implode(', ', array_column($overlaps, 'title'))])]);
    }

    /**
     * @param  array{key: string, starts_at: string|null, ends_at: string|null}  $entry
     * @return list<array{key: string, title: string, start_time: string|null, end_time: string|null}>
     */
    private function overlaps(Household $household, array $entry, User $user, CalendarAgenda $agenda): array
    {
        if ($entry['starts_at'] === null || $entry['ends_at'] === null) {
            return [];
        }

        return array_map(
            fn (array $other): array => ['key' => $other['key'], 'title' => $other['title'], 'start_time' => $other['start_time'], 'end_time' => $other['end_time']],
            $agenda->overlapping($household, CarbonImmutable::parse($entry['starts_at']), CarbonImmutable::parse($entry['ends_at']), $user->displayTimezone(), $entry['key']),
        );
    }

    /**
     * Advance reminder times that are still in the future, as datetime-local values.
     *
     * @param  array{start_date: string, starts_at: string|null}  $entry
     * @return list<array{label: string, value: string}>
     */
    private function reminderPresets(array $entry, User $user): array
    {
        $start = $entry['starts_at'] !== null
            ? CarbonImmutable::parse($entry['starts_at'])->setTimezone($user->displayTimezone())
            : CarbonImmutable::parse($entry['start_date'].' 09:00', $user->displayTimezone());

        $presets = [];

        foreach (['1 hour before' => $start->subHour(), '1 day before' => $start->subDay(), '1 week before' => $start->subWeek()] as $label => $at) {
            if ($at->isFuture()) {
                $presets[] = ['label' => $label, 'value' => $at->format('Y-m-d\TH:i')];
            }
        }

        return $presets;
    }

    private function householdOf(CalendarEvent $event): Household
    {
        return Household::query()->whereKey($event->getAttribute('household_id'))->firstOrFail();
    }

    private function requestedDate(Request $request): ?string
    {
        $date = $request->query('date');

        return Validator::make(['date' => $date], ['date' => ['required', 'date_format:Y-m-d']])->passes() && is_string($date) ? $date : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function choices(Household $household): array
    {
        return [
            'calendars' => Calendar::query()->forHousehold($household)->writable()->orderBy('name')->get(['id', 'name', 'color']),
            'members' => FamilyMember::query()->forHousehold($household)->orderBy('name')->get(['id', 'name']),
        ];
    }
}
