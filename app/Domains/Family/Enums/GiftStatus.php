<?php

namespace App\Domains\Family\Enums;

enum GiftStatus: string
{
    case Idea = 'idea';
    case Bought = 'bought';
    case Given = 'given';
}
