<?php

namespace App\Domains\Inbox\Enums;

/**
 * What an inbox item may be turned into. Only types that exist are listed.
 */
enum InboxResolution: string
{
    case Task = 'task';
    case Dismiss = 'dismiss';
}
