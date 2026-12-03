<?php

namespace App\Domains\Tasks\Enums;

enum TaskView: string
{
    case Today = 'today';
    case Upcoming = 'upcoming';
    case Overdue = 'overdue';
    case Inbox = 'inbox';
    case Next = 'next';
    case Waiting = 'waiting';
    case Someday = 'someday';
    case All = 'all';
    case Completed = 'completed';
}
