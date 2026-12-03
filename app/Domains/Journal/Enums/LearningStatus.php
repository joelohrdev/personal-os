<?php

namespace App\Domains\Journal\Enums;

enum LearningStatus: string
{
    case ToExplore = 'to_explore';
    case InProgress = 'in_progress';
    case Done = 'done';
}
