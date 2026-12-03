<?php

namespace App\Domains\Calendar\Http\Controllers;

use App\Domains\Calendar\Actions\SyncCalendarSubscription;
use App\Domains\Calendar\Http\Requests\CalendarSubscriptionRequest;
use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarSubscription;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class CalendarSubscriptionController extends Controller
{
    public function store(CalendarSubscriptionRequest $request, SyncCalendarSubscription $sync): RedirectResponse
    {
        Gate::authorize('create', CalendarSubscription::class);
        $household = $request->household();

        $subscription = DB::transaction(function () use ($request, $household): CalendarSubscription {
            $calendar = new Calendar(['name' => $request->string('name')->toString(), 'color' => $request->string('color')->toString(), 'timezone' => $request->user()->displayTimezone()]);
            $calendar->household()->associate($household)->save();

            $subscription = new CalendarSubscription(['url' => $request->string('url')->toString()]);
            $subscription->household()->associate($household);
            $subscription->calendar()->associate($calendar);
            $subscription->forceFill(['created_by' => $request->user()->id])->save();

            return $subscription;
        });

        $this->flashResult($sync->handle($subscription), $subscription);

        return back();
    }

    public function sync(Request $request, CalendarSubscription $subscription, SyncCalendarSubscription $sync): RedirectResponse
    {
        Gate::authorize('update', $subscription);

        $subscription->forceFill(['paused_at' => null])->save();
        $this->flashResult($sync->handle($subscription), $subscription);

        return back();
    }

    /**
     * Unsubscribing removes the mirrored calendar and its events; the provider is untouched.
     */
    public function destroy(CalendarSubscription $subscription): RedirectResponse
    {
        Gate::authorize('delete', $subscription);

        DB::transaction(function () use ($subscription): void {
            $calendar = $subscription->calendar;
            $subscription->events()->delete();
            $subscription->delete();
            $calendar->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Unsubscribed.')]);

        return back();
    }

    /**
     * @param  array{status: string, added: int, updated: int, removed: int}  $result
     */
    private function flashResult(array $result, CalendarSubscription $subscription): void
    {
        Inertia::flash('toast', $result['status'] === 'failed'
            ? ['type' => 'error', 'message' => $subscription->refresh()->last_error ?? __('Sync failed.')]
            : ['type' => 'success', 'message' => __('Synced: :added added, :updated updated, :removed removed.', $result)]);
    }
}
