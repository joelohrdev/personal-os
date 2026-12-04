<?php

namespace App\Domains\Chores\Enums;

/**
 * How a weekly chore plan was made.
 */
enum PlanSource: string
{
    case Ai = 'ai';
    case Even = 'even';
}
