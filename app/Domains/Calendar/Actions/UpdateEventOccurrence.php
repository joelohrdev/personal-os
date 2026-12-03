<?php

namespace App\Domains\Calendar\Actions;

use App\Domains\Calendar\Data\EventDetails;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Calendar\Models\EventException;

/**
 * Changes or cancels one occurrence of a recurring event without touching the series.
 */
class UpdateEventOccurrence
{
    public function handle(CalendarEvent $event, string $occurrence, EventDetails $details): EventException
    {
        [$startTime, $endTime] = $event->localTimes();

        $overrides = array_filter([
            'title' => $details->title !== $event->title ? $details->title : null,
            'start_time' => ! $event->all_day && $details->startTime !== $startTime ? $details->startTime : null,
            'end_time' => ! $event->all_day && $details->endTime !== $endTime ? $details->endTime : null,
            'location' => $details->location !== $event->location ? $details->location : null,
            'notes' => $details->notes !== $event->notes ? $details->notes : null,
        ], fn (?string $value): bool => $value !== null);

        return $event->exceptions()->updateOrCreate(
            ['occurrence_key' => $occurrence],
            ['cancelled' => false, 'override_data' => $overrides],
        );
    }

    public function cancel(CalendarEvent $event, string $occurrence): void
    {
        $event->exceptions()->updateOrCreate(['occurrence_key' => $occurrence], ['cancelled' => true]);
    }
}
