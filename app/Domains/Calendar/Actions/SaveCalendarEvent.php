<?php

namespace App\Domains\Calendar\Actions;

use App\Domains\Calendar\Data\EventDetails;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Identity\Models\Household;
use Illuminate\Support\Facades\DB;

class SaveCalendarEvent
{
    /**
     * Create or update an event. IDs in the details must already be validated against the household.
     */
    public function handle(Household $household, EventDetails $details, ?CalendarEvent $event = null): CalendarEvent
    {
        return DB::transaction(function () use ($household, $details, $event): CalendarEvent {
            $event ??= (new CalendarEvent)->household()->associate($household);

            $event->fill([
                'calendar_id' => $details->calendarId,
                'title' => $details->title,
                'all_day' => $details->allDay,
                'starts_at' => $details->startsAt(),
                'ends_at' => $details->endsAt(),
                'local_start_date' => $details->startDate,
                'local_end_date' => $details->endDate,
                'timezone' => $details->timezone,
                'location' => $details->location,
                'notes' => $details->notes,
                'category' => $details->category,
                'color' => $details->color,
                'recurrence_rule' => $details->recurrence?->toString(),
                'recurrence_until' => $details->recurrence?->lastOccurrence($details->startDate),
            ])->save();

            $event->familyMembers()->sync($details->familyMemberIds);

            return $event;
        });
    }
}
