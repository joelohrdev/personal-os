<?php

namespace App\Domains\Calendar\Actions;

use App\Domains\Calendar\Data\EventDetails;
use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use Illuminate\Support\Facades\DB;

/**
 * Creates reviewed events in a calendar. Events whose UID the household already has are skipped,
 * so importing the same file twice adds nothing.
 *
 * @phpstan-import-type ParsedEvent from ParseIcsFile
 */
class ImportIcsEvents
{
    public function __construct(private SaveCalendarEvent $saveCalendarEvent) {}

    /**
     * @param  list<ParsedEvent>  $events
     * @return array{imported: int, duplicates: int}
     */
    public function handle(Calendar $calendar, array $events): array
    {
        return DB::transaction(function () use ($calendar, $events): array {
            $existing = $this->existingUids($calendar, array_column($events, 'uid'));
            $imported = 0;

            foreach ($events as $parsed) {
                if (in_array($parsed['uid'], $existing, true)) {
                    continue;
                }

                $event = $this->saveCalendarEvent->handle($calendar->household, new EventDetails(
                    calendarId: $calendar->id,
                    title: $parsed['title'],
                    allDay: $parsed['all_day'],
                    startDate: $parsed['start_date'],
                    endDate: $parsed['end_date'],
                    startTime: $parsed['start_time'],
                    endTime: $parsed['end_time'],
                    timezone: $parsed['timezone'],
                    location: $parsed['location'],
                    notes: $parsed['notes'],
                    recurrence: $parsed['rule'] === null ? null : RecurrenceRule::parse($parsed['rule']),
                    category: EventCategory::from($parsed['category']),
                ));

                $event->forceFill(['ical_uid' => $parsed['uid']])->save();

                foreach ($parsed['exdates'] as $date) {
                    $event->exceptions()->create(['occurrence_key' => $date, 'cancelled' => true]);
                }

                $existing[] = $parsed['uid'];
                $imported++;
            }

            return ['imported' => $imported, 'duplicates' => count($events) - $imported];
        });
    }

    /**
     * UIDs the household already has: imported ones, and the ones this app wrote on export.
     *
     * @param  list<string>  $uids
     * @return list<string>
     */
    public function existingUids(Calendar $calendar, array $uids): array
    {
        $exportedIds = [];

        foreach ($uids as $uid) {
            if (preg_match('/^event-(\d+)@'.preg_quote(ExportCalendarToIcs::uidHost(), '/').'$/', $uid, $match) === 1) {
                $exportedIds[(int) $match[1]] = $uid;
            }
        }

        $imported = CalendarEvent::query()->forHousehold($calendar->household)->whereIn('ical_uid', $uids)
            ->pluck('ical_uid')
            ->map(fn (string $uid): string => $uid)
            ->all();

        $exported = CalendarEvent::query()->forHousehold($calendar->household)->whereKey(array_keys($exportedIds))
            ->pluck('id')
            ->map(fn (int $id): string => $exportedIds[$id])
            ->all();

        return array_values(array_unique([...$imported, ...$exported]));
    }
}
