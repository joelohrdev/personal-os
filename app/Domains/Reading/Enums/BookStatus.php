<?php

namespace App\Domains\Reading\Enums;

enum BookStatus: string
{
    case Reading = 'reading';
    case WantToRead = 'want_to_read';
    case Finished = 'finished';
}
