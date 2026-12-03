<?php

namespace App\Domains\Family\Enums;

enum Relationship: string
{
    case Me = 'self';
    case Partner = 'partner';
    case Child = 'child';
    case Parent = 'parent';
    case Sibling = 'sibling';
    case Relative = 'relative';
    case Friend = 'friend';
    case Other = 'other';
}
