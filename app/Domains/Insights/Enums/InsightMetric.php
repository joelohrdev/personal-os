<?php

namespace App\Domains\Insights\Enums;

/**
 * A metric on the insights page. Each one can be turned off, and turned-off metrics are not computed.
 */
enum InsightMetric: string
{
    case Mood = 'mood';
    case Energy = 'energy';
    case Stress = 'stress';
    case Sleep = 'sleep';
    case Habits = 'habits';
    case Tasks = 'tasks';
    case RecurringOverdue = 'recurring_overdue';
    case LifeAreas = 'life_areas';

    public function label(): string
    {
        return match ($this) {
            self::Mood => 'Mood',
            self::Energy => 'Energy',
            self::Stress => 'Stress',
            self::Sleep => 'Sleep',
            self::Habits => 'Habit adherence',
            self::Tasks => 'Task completion',
            self::RecurringOverdue => 'Recurring tasks done late',
            self::LifeAreas => 'Scheduled time by life area',
        };
    }
}
