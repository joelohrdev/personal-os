<?php

namespace App\Domains\Tasks\Enums;

enum TaskStatus: string
{
    case Inbox = 'inbox';
    case Next = 'next';
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Waiting = 'waiting';
    case Someday = 'someday';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function isOpen(): bool
    {
        return $this !== self::Completed && $this !== self::Cancelled;
    }

    /**
     * @return list<self>
     */
    public static function open(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status): bool => $status->isOpen()));
    }

    /**
     * Statuses a user may pick directly. Completion goes through CompleteTask so history is kept.
     *
     * @return list<self>
     */
    public static function selectable(): array
    {
        return [...self::open(), self::Cancelled];
    }
}
