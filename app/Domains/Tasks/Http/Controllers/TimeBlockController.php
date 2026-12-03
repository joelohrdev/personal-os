<?php

namespace App\Domains\Tasks\Http\Controllers;

use App\Domains\Calendar\Actions\SaveCalendarEvent;
use App\Domains\Calendar\Data\EventDetails;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Http\Requests\TimeBlockRequest;
use App\Domains\Tasks\Models\Task;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class TimeBlockController extends Controller
{
    /**
     * Reserve calendar time for a task and link the two.
     */
    public function store(TimeBlockRequest $request, Task $task, SaveCalendarEvent $saveCalendarEvent): RedirectResponse
    {
        Gate::authorize('update', $task);
        Gate::authorize('create', CalendarEvent::class);

        $date = $request->string('date')->toString();

        DB::transaction(function () use ($request, $task, $saveCalendarEvent, $date): void {
            $event = $saveCalendarEvent->handle($request->household(), new EventDetails(
                calendarId: $request->integer('calendar_id'),
                title: $task->title,
                allDay: false,
                startDate: $date,
                endDate: $date,
                startTime: $request->string('start_time')->toString(),
                endTime: $request->string('end_time')->toString(),
                timezone: $request->user()->displayTimezone(),
            ));

            $task->forceFill([
                'event_id' => $event->id,
                'scheduled_on' => $date,
                'status' => $task->status->isOpen() && in_array($task->status, [TaskStatus::Inbox, TaskStatus::Next], true) ? TaskStatus::Scheduled : $task->status,
            ])->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Time blocked on your calendar.')]);

        return back();
    }
}
