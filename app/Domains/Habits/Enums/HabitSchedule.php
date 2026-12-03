<?php

namespace App\Domains\Habits\Enums;

enum HabitSchedule: string
{
    /** Every day. */
    case Daily = 'daily';

    /** Chosen days of the week. */
    case Weekdays = 'weekdays';

    /** A number of times each week, on any days. */
    case Weekly = 'weekly';
}
