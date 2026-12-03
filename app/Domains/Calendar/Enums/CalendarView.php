<?php

namespace App\Domains\Calendar\Enums;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

enum CalendarView: string
{
    case Month = 'month';
    case Week = 'week';
    case Day = 'day';
    case Agenda = 'agenda';

    /**
     * @return array{CarbonImmutable, CarbonImmutable} first and last local date shown
     */
    public function range(CarbonImmutable $anchor): array
    {
        return match ($this) {
            self::Month => [$anchor->startOfMonth()->startOfWeek(CarbonInterface::SUNDAY), $anchor->endOfMonth()->endOfWeek(CarbonInterface::SATURDAY)->startOfDay()],
            self::Week => [$anchor->startOfWeek(CarbonInterface::SUNDAY), $anchor->endOfWeek(CarbonInterface::SATURDAY)->startOfDay()],
            self::Day => [$anchor, $anchor],
            self::Agenda => [$anchor, $anchor->addDays(29)],
        };
    }

    public function step(CarbonImmutable $anchor, int $direction): CarbonImmutable
    {
        return match ($this) {
            self::Month => $anchor->startOfMonth()->addMonths($direction),
            self::Week => $anchor->addWeeks($direction),
            self::Day => $anchor->addDays($direction),
            self::Agenda => $anchor->addDays(30 * $direction),
        };
    }
}
