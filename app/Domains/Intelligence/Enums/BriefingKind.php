<?php

namespace App\Domains\Intelligence\Enums;

/**
 * Read-only summaries a person can ask for. Each reads only the categories it needs.
 */
enum BriefingKind: string
{
    case Daily = 'daily';
    case WeekAhead = 'week';
    case Review = 'review';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Today',
            self::WeekAhead => 'Week ahead',
            self::Review => 'Weekly review',
        };
    }

    /**
     * @return list<AiCategory>
     */
    public function needs(): array
    {
        return match ($this) {
            self::Daily => [AiCategory::Tasks, AiCategory::Calendar, AiCategory::Bills, AiCategory::Habits, AiCategory::Inbox, AiCategory::Chores],
            self::WeekAhead => [AiCategory::Calendar, AiCategory::Tasks, AiCategory::Bills, AiCategory::Goals, AiCategory::Family, AiCategory::Documents],
            self::Review => [AiCategory::Goals, AiCategory::Habits, AiCategory::Journal, AiCategory::Tasks],
        };
    }

    public function task(string $today): string
    {
        return 'Today is '.$today.'. '.match ($this) {
            self::Daily => 'Write a short briefing for today: what is due or scheduled, what is overdue, and the one or two things most worth doing first.',
            self::WeekAhead => 'Write a briefing for the next seven days: events, deadlines, bills, birthdays and expiring documents, grouped by what needs preparing.',
            self::Review => 'Write a short weekly review: progress on goals and habits, themes from journal entries, and open tasks that look stuck. Be kind and specific.',
        }.' Each point must cite the ids of the records it is based on.';
    }
}
