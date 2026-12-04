<?php

namespace App\Domains\Intelligence\Enums;

/**
 * Kinds of records a person may allow the AI to read. Nothing is shared until they turn AI
 * on and pick categories; the sensitive ones are marked so the settings page can say so.
 */
enum AiCategory: string
{
    case Tasks = 'tasks';
    case Calendar = 'calendar';
    case Inbox = 'inbox';
    case Goals = 'goals';
    case Habits = 'habits';
    case Bills = 'bills';
    case Journal = 'journal';
    case Documents = 'documents';
    case Family = 'family';
    case Chores = 'chores';

    public function isSensitive(): bool
    {
        return in_array($this, [self::Journal, self::Documents, self::Family, self::Bills], true);
    }
}
