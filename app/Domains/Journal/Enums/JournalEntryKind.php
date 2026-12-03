<?php

namespace App\Domains\Journal\Enums;

enum JournalEntryKind: string
{
    case Entry = 'entry';
    case Memory = 'memory';
}
