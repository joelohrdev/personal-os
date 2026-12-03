<?php

namespace App\Domains\Calendar\Http\Controllers;

use App\Domains\Calendar\Http\Requests\CalendarRequest;
use App\Domains\Calendar\Models\Calendar;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('calendar/calendars', [
            'calendars' => Calendar::query()->forHousehold($this->household($request))->withCount('events')->orderBy('name')->get(),
            'timezones' => timezone_identifiers_list(),
            'defaultTimezone' => $request->user()->displayTimezone(),
            'canManage' => $request->user()->can('create', Calendar::class),
        ]);
    }

    public function store(CalendarRequest $request): RedirectResponse
    {
        Gate::authorize('create', Calendar::class);

        $calendar = new Calendar($request->validated());
        $calendar->household()->associate($request->household())->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Calendar added.')]);

        return back();
    }

    public function update(CalendarRequest $request, Calendar $calendar): RedirectResponse
    {
        Gate::authorize('update', $calendar);

        $calendar->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Calendar saved.')]);

        return back();
    }

    public function destroy(Calendar $calendar): RedirectResponse
    {
        Gate::authorize('delete', $calendar);

        if ($calendar->events()->exists()) {
            throw ValidationException::withMessages(['calendar' => __('Move or delete its events first.')]);
        }

        $calendar->delete();

        return back();
    }
}
