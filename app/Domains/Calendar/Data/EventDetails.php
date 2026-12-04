<?php

namespace App\Domains\Calendar\Data;

use App\Domains\Calendar\Enums\EventCategory;
use Carbon\CarbonImmutable;

/**
 * An event as the user typed it: wall-clock values in a time zone.
 */
class EventDetails
{
    /**
     * @param  list<int>  $familyMemberIds
     */
    public function __construct(
        public int $calendarId,
        public string $title,
        public bool $allDay,
        public string $startDate,
        public string $endDate,
        public ?string $startTime,
        public ?string $endTime,
        public string $timezone,
        public ?string $location = null,
        public ?string $notes = null,
        public array $familyMemberIds = [],
        public ?RecurrenceRule $recurrence = null,
        public EventCategory $category = EventCategory::General,
        public ?string $color = null,
    ) {}

    public function startsAt(): ?CarbonImmutable
    {
        return $this->instant($this->startDate, $this->startTime);
    }

    public function endsAt(): ?CarbonImmutable
    {
        return $this->instant($this->endDate, $this->endTime);
    }

    /**
     * A wall-clock time skipped by a daylight-saving change moves forward.
     */
    private function instant(string $date, ?string $time): ?CarbonImmutable
    {
        if ($this->allDay || $time === null) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d H:i', "{$date} {$time}", $this->timezone)?->utc();
    }
}
