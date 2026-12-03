<?php

namespace App\Domains\Reminders\Http\Controllers;

use App\Domains\Reminders\Actions\ScheduleReminder;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Http\Requests\StoreReminderRequest;
use App\Domains\Reminders\Models\Reminder;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReminderController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $timezone = $user->displayTimezone();
        $present = fn (Reminder $reminder): array => $reminder->present($timezone);

        return Inertia::render('reminders/index', [
            'delivered' => Reminder::query()->for($user)->where('status', ReminderStatus::Sent)
                ->latest('scheduled_at')->limit(50)->get()->map($present),
            'upcoming' => Reminder::query()->for($user)->whereIn('status', [ReminderStatus::Pending, ReminderStatus::Queued])
                ->orderBy('scheduled_at')->limit(50)->get()->map($present),
            'failed' => Reminder::query()->for($user)->where('status', ReminderStatus::Failed)
                ->latest('scheduled_at')->limit(20)->get()->map($present),
        ]);
    }

    public function store(StoreReminderRequest $request, ScheduleReminder $scheduleReminder): RedirectResponse
    {
        $subject = $request->subject() ?? abort(404);
        Gate::authorize('view', $subject);

        $scheduleReminder->handle($request->household(), $request->user(), $subject, $request->subjectTitle($subject), $request->remindAt());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Reminder set.')]);

        return back();
    }

    public function read(Reminder $reminder): RedirectResponse
    {
        Gate::authorize('update', $reminder);

        $reminder->forceFill(['read_at' => $reminder->read_at ?? now()])->save();

        return back();
    }

    public function destroy(Reminder $reminder): RedirectResponse
    {
        Gate::authorize('update', $reminder);

        if ($reminder->status !== ReminderStatus::Pending) {
            throw ValidationException::withMessages(['reminder' => __('Only a reminder that has not been sent can be cancelled.')]);
        }

        $reminder->forceFill(['status' => ReminderStatus::Cancelled])->save();

        return back();
    }
}
