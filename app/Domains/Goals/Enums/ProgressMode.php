<?php

namespace App\Domains\Goals\Enums;

/**
 * How a goal's progress percentage is worked out.
 */
enum ProgressMode: string
{
    /** The latest percentage recorded in an update. */
    case Manual = 'manual';

    /** Where the latest recorded value sits between the start and target values. */
    case Metric = 'metric';

    /** Completed milestones out of all milestones. */
    case Milestones = 'milestones';

    /** Completed tasks out of those not cancelled, counting tasks linked directly or through a project. */
    case Tasks = 'tasks';

    /** The average progress of the goals below it that have any. */
    case Children = 'children';

    public function description(): string
    {
        return match ($this) {
            self::Manual => 'You set the percentage when you record an update.',
            self::Metric => 'Where the latest value sits between the start and target values.',
            self::Milestones => 'Completed milestones out of all milestones.',
            self::Tasks => 'Completed tasks out of those not cancelled, counting tasks linked directly or through a project.',
            self::Children => 'The average progress of the goals below it.',
        };
    }
}
