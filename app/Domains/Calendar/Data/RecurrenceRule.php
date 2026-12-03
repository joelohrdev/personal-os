<?php

namespace App\Domains\Calendar\Data;

use App\Domains\Calendar\Enums\RecurrenceFrequency;
use Carbon\CarbonImmutable;
use Generator;
use InvalidArgumentException;

/**
 * A subset of iCalendar RRULE: FREQ, INTERVAL, BYDAY (weekly), UNTIL (a date) and COUNT.
 * Dates are local calendar dates in the event's own time zone, so a series keeps its
 * wall-clock time across daylight-saving changes. Occurrences are computed for a bounded
 * range and never stored.
 */
final readonly class RecurrenceRule
{
    private const array DAYS = [1 => 'MO', 2 => 'TU', 3 => 'WE', 4 => 'TH', 5 => 'FR', 6 => 'SA', 7 => 'SU'];

    /** Safety stop for pathological rules. */
    private const int MAX_CANDIDATES = 50_000;

    /**
     * @param  list<int>  $weekdays  ISO weekdays (1 = Monday), weekly rules only
     */
    public function __construct(
        public RecurrenceFrequency $frequency,
        public int $interval = 1,
        public array $weekdays = [],
        public ?string $until = null,
        public ?int $count = null,
    ) {
        if ($interval < 1) {
            throw new InvalidArgumentException('The interval must be at least 1.');
        }
    }

    public static function parse(string $rule): self
    {
        $parts = [];

        foreach (explode(';', $rule) as $part) {
            [$name, $value] = array_pad(explode('=', $part, 2), 2, '');
            $parts[strtoupper($name)] = $value;
        }

        $until = isset($parts['UNTIL']) ? CarbonImmutable::createFromFormat('!Ymd', substr($parts['UNTIL'], 0, 8), 'UTC')?->toDateString() : null;

        return new self(
            frequency: RecurrenceFrequency::from($parts['FREQ'] ?? ''),
            interval: (int) ($parts['INTERVAL'] ?? 1),
            weekdays: isset($parts['BYDAY'])
                ? array_values(array_filter(array_map(fn (string $day): int|false => array_search($day, self::DAYS, true), explode(',', $parts['BYDAY']))))
                : [],
            until: $until,
            count: isset($parts['COUNT']) ? (int) $parts['COUNT'] : null,
        );
    }

    public function toString(): string
    {
        $weekdays = $this->weekdays;
        sort($weekdays);

        return implode(';', array_filter([
            'FREQ='.$this->frequency->value,
            $this->interval > 1 ? 'INTERVAL='.$this->interval : null,
            $this->frequency === RecurrenceFrequency::Weekly && $weekdays !== []
                ? 'BYDAY='.implode(',', array_map(fn (int $day): string => self::DAYS[$day], $weekdays))
                : null,
            $this->until !== null ? 'UNTIL='.str_replace('-', '', $this->until) : null,
            $this->count !== null ? 'COUNT='.$this->count : null,
        ]));
    }

    /**
     * Start dates of occurrences between two local dates, inclusive.
     *
     * @return list<string>
     */
    public function occurrences(string $seriesStart, string $from, string $to): array
    {
        $limit = $this->until !== null && $this->until < $to ? $this->until : $to;
        $dates = [];
        $seen = 0;

        foreach ($this->candidates($seriesStart) as $date) {
            if ($date > $limit || ($this->count !== null && ++$seen > $this->count)) {
                break;
            }

            if ($date >= $from) {
                $dates[] = $date;
            }
        }

        return $dates;
    }

    public function includes(string $seriesStart, string $date): bool
    {
        return $this->occurrences($seriesStart, $date, $date) === [$date];
    }

    /**
     * The first occurrence after a date, or null when the series has ended.
     */
    public function nextAfter(string $seriesStart, string $date): ?string
    {
        $seen = 0;

        foreach ($this->candidates($seriesStart) as $candidate) {
            if (($this->until !== null && $candidate > $this->until) || ($this->count !== null && ++$seen > $this->count)) {
                return null;
            }

            if ($candidate > $date) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * The date one interval after another, for series that restart from the last completion.
     */
    public function oneIntervalAfter(string $date): string
    {
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'UTC') ?? throw new InvalidArgumentException('Invalid date.');

        $next = match ($this->frequency) {
            RecurrenceFrequency::Daily => $from->addDays($this->interval),
            RecurrenceFrequency::Weekly => $from->addWeeks($this->interval),
            RecurrenceFrequency::Monthly => $from->addMonthsNoOverflow($this->interval),
            RecurrenceFrequency::Yearly => $from->addYearsNoOverflow($this->interval),
        };

        return $next->toDateString();
    }

    /**
     * The last occurrence's start date, or null when the series never ends.
     */
    public function lastOccurrence(string $seriesStart): ?string
    {
        if ($this->until === null && $this->count === null) {
            return null;
        }

        $last = null;
        $seen = 0;

        foreach ($this->candidates($seriesStart) as $date) {
            if (($this->until !== null && $date > $this->until) || ($this->count !== null && ++$seen > $this->count)) {
                break;
            }

            $last = $date;
        }

        return $last;
    }

    /**
     * @return Generator<int, string>
     */
    private function candidates(string $seriesStart): Generator
    {
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $seriesStart, 'UTC') ?? throw new InvalidArgumentException('Invalid start date.');

        for ($step = 0; $step < self::MAX_CANDIDATES; $step++) {
            switch ($this->frequency) {
                case RecurrenceFrequency::Daily:
                    yield $start->addDays($step * $this->interval)->toDateString();
                    break;
                case RecurrenceFrequency::Weekly:
                    $week = $start->startOfWeek()->addWeeks($step * $this->interval);
                    $weekdays = $this->weekdays === [] ? [$start->dayOfWeekIso] : $this->weekdays;
                    sort($weekdays);

                    foreach ($weekdays as $weekday) {
                        $date = $week->addDays($weekday - 1);

                        if ($date->greaterThanOrEqualTo($start)) {
                            yield $date->toDateString();
                        }
                    }
                    break;
                case RecurrenceFrequency::Monthly:
                    $month = $start->startOfMonth()->addMonthsNoOverflow($step * $this->interval);

                    if ($start->day <= $month->daysInMonth) {
                        yield $month->setDay($start->day)->toDateString();
                    }
                    break;
                case RecurrenceFrequency::Yearly:
                    $year = $start->year + $step * $this->interval;

                    if (checkdate($start->month, $start->day, $year)) {
                        yield sprintf('%04d-%02d-%02d', $year, $start->month, $start->day);
                    }
                    break;
            }
        }
    }
}
