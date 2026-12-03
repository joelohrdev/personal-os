<?php

namespace App\Domains\Goals\Enums;

enum GoalStatus: string
{
    case NotStarted = 'not_started';
    case Active = 'active';
    case OnHold = 'on_hold';
    case Achieved = 'achieved';
    case Abandoned = 'abandoned';

    public function isOpen(): bool
    {
        return in_array($this, [self::NotStarted, self::Active, self::OnHold], true);
    }
}
