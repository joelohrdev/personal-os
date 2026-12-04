<?php

namespace App\Domains\Calendar\Support;

use Carbon\CarbonImmutable;

/**
 * US federal holidays and widely kept observances, on the day they fall (not the weekday a
 * federal holiday is observed on). Each carries a key the calendar uses to pick its icon.
 */
class UsHolidays
{
    /**
     * @return list<array{date: string, name: string, key: string}>
     */
    public static function between(string $from, string $to): array
    {
        $holidays = [];

        for ($year = (int) substr($from, 0, 4); $year <= (int) substr($to, 0, 4); $year++) {
            foreach (self::forYear($year) as $holiday) {
                if ($holiday['date'] >= $from && $holiday['date'] <= $to) {
                    $holidays[] = $holiday;
                }
            }
        }

        return $holidays;
    }

    /**
     * @return list<array{date: string, name: string, key: string}>
     */
    private static function forYear(int $year): array
    {
        $fixed = fn (int $month, int $day): CarbonImmutable => CarbonImmutable::create($year, $month, $day);
        $nth = fn (string $nth, string $weekday, int $month): CarbonImmutable => CarbonImmutable::parse("{$nth} {$weekday} of {$year}-{$month}");
        $last = fn (string $weekday, int $month): CarbonImmutable => CarbonImmutable::parse("last {$weekday} of {$year}-{$month}");

        $holidays = [
            ['new-year', 'New Year’s Day', $fixed(1, 1)],
            ['mlk', 'Martin Luther King Jr. Day', $nth('third', 'monday', 1)],
            ['valentine', 'Valentine’s Day', $fixed(2, 14)],
            ['presidents', 'Presidents’ Day', $nth('third', 'monday', 2)],
            ['st-patrick', 'St. Patrick’s Day', $fixed(3, 17)],
            ['easter', 'Easter', self::easter($year)],
            ['mother', 'Mother’s Day', $nth('second', 'sunday', 5)],
            ['memorial', 'Memorial Day', $last('monday', 5)],
            ['father', 'Father’s Day', $nth('third', 'sunday', 6)],
            ['juneteenth', 'Juneteenth', $fixed(6, 19)],
            ['independence', 'Independence Day', $fixed(7, 4)],
            ['labor', 'Labor Day', $nth('first', 'monday', 9)],
            ['columbus', 'Columbus Day', $nth('second', 'monday', 10)],
            ['halloween', 'Halloween', $fixed(10, 31)],
            ['veterans', 'Veterans Day', $fixed(11, 11)],
            ['thanksgiving', 'Thanksgiving', $nth('fourth', 'thursday', 11)],
            ['christmas-eve', 'Christmas Eve', $fixed(12, 24)],
            ['christmas', 'Christmas Day', $fixed(12, 25)],
            ['new-year-eve', 'New Year’s Eve', $fixed(12, 31)],
        ];

        return array_map(fn (array $holiday): array => [
            'date' => $holiday[2]->toDateString(),
            'name' => $holiday[1],
            'key' => $holiday[0],
        ], $holidays);
    }

    /**
     * Easter Sunday by the anonymous Gregorian algorithm, so the calendar PHP extension is not needed.
     */
    private static function easter(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($year, $month, $day);
    }
}
