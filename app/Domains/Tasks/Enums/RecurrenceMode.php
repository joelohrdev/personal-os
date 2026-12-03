<?php

namespace App\Domains\Tasks\Enums;

enum RecurrenceMode: string
{
    /** Due on the schedule, whenever the last one was done. */
    case Fixed = 'fixed';

    /** Due one interval after the last completion. */
    case AfterCompletion = 'after_completion';
}
