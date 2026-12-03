<?php

namespace App\Domains\Projects\Enums;

enum ProjectStatus: string
{
    /** In the parking lot: worth keeping, not yet committed to. */
    case Idea = 'idea';
    case Planned = 'planned';
    case Active = 'active';
    case OnHold = 'on_hold';
    case Completed = 'completed';
    case Archived = 'archived';

    /**
     * Columns on the board, in order.
     *
     * @return list<self>
     */
    public static function board(): array
    {
        return [self::Planned, self::Active, self::OnHold, self::Completed];
    }
}
