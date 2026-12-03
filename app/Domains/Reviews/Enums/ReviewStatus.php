<?php

namespace App\Domains\Reviews\Enums;

enum ReviewStatus: string
{
    case Draft = 'draft';
    case Completed = 'completed';
}
