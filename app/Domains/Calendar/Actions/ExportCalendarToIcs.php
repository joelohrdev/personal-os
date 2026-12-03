<?php

namespace App\Domains\Calendar\Actions;

use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Calendar\Models\EventException;
use Carbon\CarbonImmutable;

/**
 * Writes a calendar as an iCalendar (RFC 5545) file.
 *
 * Timed events carry their IANA time zone so repeating events keep their wall-clock time.
 * Cancelled occurrences become EXDATEs. Edited single occurrences are exported as the series.
 */
class ExportCalendarToIcs
{
    /**
     * The domain part of UIDs for events created in this app.
     */
    public static function uidHost(): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : 'personal-os';
    }

    public function handle(Calendar $calendar): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Personal OS//Calendar//EN',
            'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:'.$this->text($calendar->name),
            'X-WR-TIMEZONE:'.$calendar->timezone,
        ];
        $stamp = now()->utc()->format('Ymd\THis\Z');

        $calendar->events()->with('exceptions')->orderBy('local_start_date')->orderBy('id')
            ->each(function (CalendarEvent $event) use (&$lines, $stamp): void {
                array_push($lines, ...$this->event($event, $stamp));
            });

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map($this->fold(...), $lines))."\r\n";
    }

    /**
     * @return list<string>
     */
    private function event(CalendarEvent $event, string $stamp): array
    {
        $lines = [
            'BEGIN:VEVENT',
            'UID:'.$this->text($event->ical_uid ?? "event-{$event->id}@".self::uidHost()),
            'DTSTAMP:'.$stamp,
            'SUMMARY:'.$this->text($event->title),
        ];

        if ($event->all_day) {
            $lines[] = 'DTSTART;VALUE=DATE:'.$event->local_start_date->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:'.$event->local_end_date->toImmutable()->addDay()->format('Ymd');
        } else {
            [$startTime, $endTime] = $event->localTimes();
            $lines[] = "DTSTART;TZID={$event->timezone}:".$event->local_start_date->format('Ymd').'T'.str_replace(':', '', (string) $startTime).'00';
            $lines[] = "DTEND;TZID={$event->timezone}:".$event->local_end_date->format('Ymd').'T'.str_replace(':', '', (string) $endTime).'00';
        }

        if ($event->recurrence_rule !== null) {
            $lines[] = 'RRULE:'.$this->rule($event);

            foreach ($event->exceptions->where('cancelled', true) as $exception) {
                /** @var EventException $exception */
                $lines[] = $event->all_day
                    ? 'EXDATE;VALUE=DATE:'.str_replace('-', '', $exception->occurrence_key)
                    : "EXDATE;TZID={$event->timezone}:".str_replace('-', '', $exception->occurrence_key).'T'.str_replace(':', '', (string) $event->localTimes()[0]).'00';
            }
        }

        if ($event->location !== null) {
            $lines[] = 'LOCATION:'.$this->text($event->location);
        }

        if ($event->notes !== null) {
            $lines[] = 'DESCRIPTION:'.$this->text($event->notes);
        }

        $lines[] = 'CATEGORIES:'.strtoupper($event->category->value);
        $lines[] = 'END:VEVENT';

        return $lines;
    }

    /**
     * RFC 5545 needs UNTIL in UTC when the start has a time zone: the end of the last local day.
     */
    private function rule(CalendarEvent $event): string
    {
        $rule = (string) $event->recurrence_rule;

        if ($event->all_day) {
            return $rule;
        }

        return (string) preg_replace_callback('/UNTIL=(\d{8})/', fn (array $match): string => 'UNTIL='.CarbonImmutable::createFromFormat('!Ymd', $match[1], $event->timezone)?->endOfDay()->utc()->format('Ymd\THis\Z'), $rule);
    }

    private function text(string $value): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $value);
    }

    /**
     * Lines longer than 75 octets continue on the next line after a space, without splitting characters.
     */
    private function fold(string $line): string
    {
        $folded = '';
        $length = 0;
        $limit = 75;

        foreach (mb_str_split($line) as $character) {
            $bytes = strlen($character);

            if ($length + $bytes > $limit) {
                $folded .= "\r\n ";
                $length = 0;
                $limit = 74;
            }

            $folded .= $character;
            $length += $bytes;
        }

        return $folded;
    }
}
