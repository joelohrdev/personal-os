<?php

namespace App\Domains\Identity\Enums;

/**
 * Owner: everything, including members, settings and private documents.
 * Adult: adds and edits household records.
 * Member: sees household records and keeps their own private ones (journal, habits, reviews).
 */
enum HouseholdRole: string
{
    case Owner = 'owner';
    case Adult = 'adult';
    case Member = 'member';

    public function canEditRecords(): bool
    {
        return $this === self::Owner || $this === self::Adult;
    }

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Adult => 'Adult (can edit)',
            self::Member => 'Member (view only)',
        };
    }
}
