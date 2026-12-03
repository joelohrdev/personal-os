<?php

namespace App\Domains\Identity\Enums;

enum AuditAction: string
{
    case HouseholdCreated = 'household.created';
    case HouseholdUpdated = 'household.updated';
}
