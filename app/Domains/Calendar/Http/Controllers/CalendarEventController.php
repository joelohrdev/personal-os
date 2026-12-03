<?php

namespace App\Domains\Calendar\Http\Controllers;

use App\Domains\Calendar\Actions\SaveCalendarEvent;
use App\Domains\Calendar\Enums\CalendarView;
use App\Domains\Calendar\Http\Requests\CalendarEventRequest;
use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Calendar\Queries\CalendarAgenda;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Identity\Models\Household;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Http\Controllers\Controller;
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
            'entries' => $agenda->between($household, $from->toDateString(), $to->toDateString(), $request->user()->displayTimezone(), $calendarId, $memberId),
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
            ...$this->choices($this->household($request)),
        ]);
    }

    public function store(CalendarEventRequest $request, SaveCalendarEvent $saveCalendarEvent): RedirectResponse
    {
        Gate::authorize('create', CalendarEvent::class);

        $event = $saveCalendarEvent->handle($request->household(), $request->details());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Event added.')]);

        return to_route('calendar.index', ['date' => $event->local_start_date->toDateString()]);
    }

    public function show(Request $request, CalendarEvent $event): Response
    {
        Gate::authorize('view', $event);

        $start = $event->starts_at?->toImmutable()->setTimezone($event->timezone);
        $end = $event->ends_at?->toImmutable()->setTimezone($event->timezone);

        return Inertia::render('calendar/show', [
            'event' => [
                ...$event->only('id', 'calendar_id', 'title', 'all_day', 'timezone', 'location', 'notes'),
                'start_date' => $event->local_start_date->toDateString(),
                'end_date' => $event->local_end_date->toDateString(),
                'start_time' => $start?->format('H:i'),
                'end_time' => $end?->format('H:i'),
                'family_member_ids' => $event->familyMembers()->pluck('family_members.id'),
            ],
            'tasks' => $event->tasks()->whereNull('archived_at')->orderBy('id')->get(['id', 'title', 'status']),
            'timezones' => timezone_identifiers_list(),
            ...$this->choices($this->household($request)),
            'reminders' => Reminder::query()->for($request->user())->whereMorphedTo('subject', $event)
                ->whereIn('status', [ReminderStatus::Pending, ReminderStatus::Queued, ReminderStatus::Sent])
                ->orderBy('scheduled_at')->limit(20)->get()
                ->map(fn (Reminder $reminder): array => $reminder->present($request->user()->displayTimezone())),
            'canManage' => $request->user()->can('update', $event),
        ]);
    }

    public function update(CalendarEventRequest $request, CalendarEvent $event, SaveCalendarEvent $saveCalendarEvent): RedirectResponse
    {
        Gate::authorize('update', $event);

        $saveCalendarEvent->handle($request->household(), $request->details(), $event);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Event saved.')]);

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
            'calendars' => Calendar::query()->forHousehold($household)->orderBy('name')->get(['id', 'name', 'color']),
            'members' => FamilyMember::query()->forHousehold($household)->orderBy('name')->get(['id', 'name']),
        ];
    }
}
