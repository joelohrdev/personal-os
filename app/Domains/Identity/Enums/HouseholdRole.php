<?php

namespace App\Domains\Identity\Enums;

enum HouseholdRole: string
{
    case Owner = 'owner';
    case Member = 'member';
}
