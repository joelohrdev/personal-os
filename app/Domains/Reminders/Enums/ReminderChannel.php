<?php

namespace App\Domains\Reminders\Enums;

enum ReminderChannel: string
{
    /** Shown in the app's reminder list. Email and push can be added later. */
    case InApp = 'in_app';
}
