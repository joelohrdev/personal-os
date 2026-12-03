<?php

namespace App\Domains\Calendar\Http\Controllers;

use App\Domains\Calendar\Actions\ExportCalendarToIcs;
use App\Domains\Calendar\Actions\ImportIcsEvents;
use App\Domains\Calendar\Actions\ParseIcsFile;
use App\Domains\Calendar\Http\Requests\IcsImportRequest;
use App\Domains\Calendar\Models\Calendar;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * ICS export, and import in two steps: upload and read the file, then review and confirm.
 */
class CalendarTransferController extends Controller
{
    private const int REVIEW_MINUTES = 60;

    public function export(Calendar $calendar, ExportCalendarToIcs $export): Response
    {
        Gate::authorize('view', $calendar);

        return response($export->handle($calendar), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.(Str::slug($calendar->name) ?: 'calendar').'.ics"',
        ]);
    }

    public function store(IcsImportRequest $request, Calendar $calendar, ParseIcsFile $parse): RedirectResponse
    {
        Gate::authorize('update', $calendar);

        $parsed = $parse->handle((string) $request->file('file')?->get(), $calendar->timezone);
        $token = Str::random(32);

        Cache::put($this->cacheKey($request, $calendar, $token), $parsed, now()->addMinutes(self::REVIEW_MINUTES));

        return to_route('calendars.import.show', [$calendar, $token]);
    }

    public function show(Request $request, Calendar $calendar, string $token, ImportIcsEvents $import): InertiaResponse|RedirectResponse
    {
        Gate::authorize('update', $calendar);

        $parsed = Cache::get($this->cacheKey($request, $calendar, $token));

        if (! is_array($parsed)) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => __('That import has expired. Upload the file again.')]);

            return to_route('calendars.index');
        }

        $duplicates = $import->existingUids($calendar, array_column($parsed['events'], 'uid'));

        return Inertia::render('calendar/import', [
            'calendar' => $calendar->only('id', 'name', 'color'),
            'token' => $token,
            'events' => array_map(fn (array $event): array => [...$event, 'duplicate' => in_array($event['uid'], $duplicates, true)], $parsed['events']),
            'skipped' => $parsed['skipped'],
        ]);
    }

    public function confirm(IcsImportRequest $request, Calendar $calendar, string $token, ImportIcsEvents $import): RedirectResponse
    {
        Gate::authorize('update', $calendar);

        $key = $this->cacheKey($request, $calendar, $token);
        $parsed = Cache::pull($key);
        abort_unless(is_array($parsed), 404);

        $chosen = $request->collect('uids')->all();
        $result = $import->handle($calendar, array_values(array_filter($parsed['events'], fn (array $event): bool => in_array($event['uid'], $chosen, true))));

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{0} Nothing new to import.|{1} Imported 1 event.|[2,*] Imported :count events.', $result['imported'])]);

        return to_route('calendar.index');
    }

    /**
     * Reviews belong to the user and calendar that uploaded them.
     */
    private function cacheKey(Request $request, Calendar $calendar, string $token): string
    {
        return "ics-import:{$request->user()?->id}:{$calendar->id}:{$token}";
    }
}
