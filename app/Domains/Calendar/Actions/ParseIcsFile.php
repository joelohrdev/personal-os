<?php

namespace App\Domains\Calendar\Actions;

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\EventCategory;
use Carbon\CarbonImmutable;
use DateInterval;
use Throwable;

/**
 * Reads VEVENTs from an iCalendar file into plain arrays for review.
 *
 * The file is untrusted: text is stripped of control characters and trimmed to the
 * app's limits, unknown time zones fall back to the calendar's, and anything the app
 * cannot represent is dropped with a warning instead of being guessed at.
 *
 * @phpstan-type ParsedEvent array{uid: string, title: string, all_day: bool, start_date: string, end_date: string, start_time: string|null, end_time: string|null, timezone: string, location: string|null, notes: string|null, rule: string|null, exdates: list<string>, category: string, warnings: list<string>}
 */
class ParseIcsFile
{
    public const int MAX_EVENTS = 500;

    /**
     * @return array{events: list<ParsedEvent>, skipped: list<string>}
     */
    public function handle(string $contents, string $defaultTimezone): array
    {
        $events = [];
        $skipped = [];
        $seen = [];

        foreach ($this->components($this->unfold($contents)) as $properties) {
            if (count($events) >= self::MAX_EVENTS) {
                $skipped[] = __('Only the first :count events were read.', ['count' => self::MAX_EVENTS]);
                break;
            }

            $title = $this->clean($this->value($properties, 'SUMMARY') ?? '', 255) ?: __('Untitled event');

            if (isset($properties['RECURRENCE-ID'])) {
                $skipped[] = __('":title": a changed single occurrence of a repeating event was not imported.', ['title' => $title]);

                continue;
            }

            if (strtoupper($this->value($properties, 'STATUS') ?? '') === 'CANCELLED') {
                continue;
            }

            try {
                $event = $this->event($properties, $title, $defaultTimezone);
            } catch (Throwable) {
                $skipped[] = __('":title": the date could not be read.', ['title' => $title]);

                continue;
            }

            if (isset($seen[$event['uid']])) {
                continue;
            }

            $seen[$event['uid']] = true;
            $events[] = $event;
        }

        return ['events' => $events, 'skipped' => $skipped];
    }

    /**
     * @param  array<string, list<array{params: array<string, string>, value: string}>>  $properties
     * @return ParsedEvent
     */
    private function event(array $properties, string $title, string $defaultTimezone): array
    {
        $warnings = [];
        $start = $properties['DTSTART'][0] ?? throw new \InvalidArgumentException('No start.');
        $allDay = ($start['params']['VALUE'] ?? '') === 'DATE' || preg_match('/^\d{8}$/', $start['value']) === 1;
        $timezone = $this->timezone($start['params']['TZID'] ?? null, $defaultTimezone, $warnings);
        $startsAt = $this->moment($start['value'], $timezone);

        $end = $properties['DTEND'][0] ?? null;
        $duration = $this->value($properties, 'DURATION');
        $endsAt = match (true) {
            $end !== null => $this->moment($end['value'], $this->timezone($end['params']['TZID'] ?? null, $timezone, $warnings)),
            $duration !== null => $startsAt->add(new DateInterval(ltrim(strtoupper($duration), '+'))),
            $allDay => $startsAt->addDay(),
            default => $startsAt,
        };

        if ($allDay) {
            $endDate = $endsAt->subDay()->max($startsAt);
        } else {
            $endDate = $endsAt->setTimezone($timezone)->max($startsAt);
        }

        $rule = $this->rule($this->value($properties, 'RRULE'), $timezone, $warnings);
        $exdates = [];

        foreach ($rule === null ? [] : ($properties['EXDATE'] ?? []) as $exdate) {
            foreach (explode(',', $exdate['value']) as $value) {
                $exdates[] = $this->moment($value, $this->timezone($exdate['params']['TZID'] ?? null, $timezone, $warnings))->setTimezone($timezone)->toDateString();
            }
        }

        $category = EventCategory::tryFrom(strtolower(explode(',', $this->value($properties, 'CATEGORIES') ?? '')[0])) ?? EventCategory::General;
        $notes = $this->clean($this->value($properties, 'DESCRIPTION') ?? '', 5000);

        return [
            'uid' => $this->clean($this->value($properties, 'UID') ?? '', 255) ?: sha1($title.'|'.$start['value']).'@import',
            'title' => $title,
            'all_day' => $allDay,
            'start_date' => $startsAt->setTimezone($timezone)->toDateString(),
            'end_date' => $endDate->setTimezone($timezone)->toDateString(),
            'start_time' => $allDay ? null : $startsAt->setTimezone($timezone)->format('H:i'),
            'end_time' => $allDay ? null : $endDate->setTimezone($timezone)->format('H:i'),
            'timezone' => $timezone,
            'location' => $this->clean($this->value($properties, 'LOCATION') ?? '', 255) ?: null,
            'notes' => $notes === '' ? null : $notes,
            'rule' => $rule,
            'exdates' => array_values(array_unique($exdates)),
            'category' => $category->value,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    /**
     * Keeps only rules the app can repeat exactly; anything else imports the first occurrence.
     *
     * @param  list<string>  $warnings
     */
    private function rule(?string $value, string $timezone, array &$warnings): ?string
    {
        if ($value === null) {
            return null;
        }

        $parts = [];

        foreach (explode(';', strtoupper($value)) as $part) {
            [$name, $partValue] = array_pad(explode('=', $part, 2), 2, '');
            $parts[$name] = $partValue;
        }

        unset($parts['WKST']);
        $supported = array_diff_key($parts, array_flip(['FREQ', 'INTERVAL', 'BYDAY', 'UNTIL', 'COUNT'])) === []
            && (! isset($parts['BYDAY']) || ($parts['FREQ'] === 'WEEKLY' && preg_match('/^(MO|TU|WE|TH|FR|SA|SU)(,(MO|TU|WE|TH|FR|SA|SU))*$/', $parts['BYDAY']) === 1));

        if (isset($parts['UNTIL']) && str_ends_with($parts['UNTIL'], 'Z')) {
            $parts['UNTIL'] = CarbonImmutable::createFromFormat('Ymd\THis\Z', $parts['UNTIL'], 'UTC')?->setTimezone($timezone)->format('Ymd') ?? '';
        }

        try {
            $rule = $supported ? RecurrenceRule::parse(implode(';', array_map(fn (string $name, string $partValue): string => "{$name}={$partValue}", array_keys($parts), $parts))) : null;
        } catch (Throwable) {
            $rule = null;
        }

        if ($rule === null) {
            $warnings[] = $this->translate('This repeat pattern is not supported. Only the first occurrence will be imported.');

            return null;
        }

        return $rule->toString();
    }

    /**
     * @param  list<string>  $warnings
     */
    private function timezone(?string $tzid, string $fallback, array &$warnings): string
    {
        if ($tzid === null || $tzid === '') {
            return $fallback;
        }

        $tzid = trim($tzid, '"/');

        if (in_array($tzid, timezone_identifiers_list(), true)) {
            return $tzid;
        }

        $warnings[] = $this->translate('Unknown time zone ":zone": times are read in :fallback.', ['zone' => $this->clean($tzid, 64), 'fallback' => $fallback]);

        return $fallback;
    }

    private function moment(string $value, string $timezone): CarbonImmutable
    {
        $value = trim($value);

        $moment = match (true) {
            preg_match('/^\d{8}$/', $value) === 1 => CarbonImmutable::createFromFormat('!Ymd', $value, $timezone),
            preg_match('/^\d{8}T\d{6}Z$/', $value) === 1 => CarbonImmutable::createFromFormat('Ymd\THis\Z', $value, 'UTC'),
            preg_match('/^\d{8}T\d{6}$/', $value) === 1 => CarbonImmutable::createFromFormat('Ymd\THis', $value, $timezone),
            default => null,
        };

        return $moment ?: throw new \InvalidArgumentException('Unreadable date.');
    }

    /**
     * @param  array<string, list<array{params: array<string, string>, value: string}>>  $properties
     */
    private function value(array $properties, string $name): ?string
    {
        $value = $properties[$name][0]['value'] ?? null;

        return $value === null ? null : str_replace(['\n', '\N', '\,', '\;', '\\\\'], ["\n", "\n", ',', ';', '\\'], $value);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function translate(string $text, array $replace = []): string
    {
        $line = __($text, $replace);

        return is_string($line) ? $line : $text;
    }

    private function clean(string $value, int $limit): string
    {
        $value = (string) preg_replace('/[^\P{C}\n\t]/u', '', mb_scrub($value, 'UTF-8'));

        return mb_substr(trim($value), 0, $limit);
    }

    /**
     * @return list<string>
     */
    private function unfold(string $contents): array
    {
        $contents = str_replace(["\r\n", "\r"], "\n", $contents);

        return explode("\n", (string) preg_replace("/\n[ \t]/", '', $contents));
    }

    /**
     * Properties of each top-level VEVENT. Nested components such as alarms are ignored.
     *
     * @param  list<string>  $lines
     * @return \Generator<int, array<string, list<array{params: array<string, string>, value: string}>>>
     */
    private function components(array $lines): \Generator
    {
        $properties = null;
        $depth = 0;

        foreach ($lines as $line) {
            $upper = strtoupper(trim($line));

            if ($upper === 'BEGIN:VEVENT' && $properties === null) {
                $properties = [];
                $depth = 0;

                continue;
            }

            if ($properties === null) {
                continue;
            }

            if (str_starts_with($upper, 'BEGIN:')) {
                $depth++;

                continue;
            }

            if (str_starts_with($upper, 'END:')) {
                if ($depth > 0) {
                    $depth--;

                    continue;
                }

                if ($upper === 'END:VEVENT') {
                    yield $properties;
                    $properties = null;
                }

                continue;
            }

            if ($depth > 0 || ! preg_match('/^([A-Za-z0-9-]+)((?:;[^:;]+=(?:"[^"]*"|[^:;]*))*):(.*)$/s', $line, $match)) {
                continue;
            }

            $params = [];

            preg_match_all('/;([^=;:]+)=("[^"]*"|[^;:]*)/', $match[2], $paramMatches, PREG_SET_ORDER);

            foreach ($paramMatches as $param) {
                $params[strtoupper($param[1])] = trim($param[2], '"');
            }

            $properties[strtoupper($match[1])][] = ['params' => $params, 'value' => $match[3]];
        }
    }
}
