<?php

namespace App\Domains\Goals\Enums;

/**
 * Life vision → annual goals → 90-day objectives. Projects, habits and tasks hang below these.
 */
enum GoalLevel: string
{
    case Vision = 'vision';
    case Annual = 'annual';
    case Quarter = 'quarter';

    /**
     * The level a goal's parent must have, or null when it has none.
     */
    public function parentLevel(): ?self
    {
        return match ($this) {
            self::Vision => null,
            self::Annual => self::Vision,
            self::Quarter => self::Annual,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Vision => 'Life vision',
            self::Annual => 'Annual goal',
            self::Quarter => '90-day objective',
        };
    }
}
