<?php

namespace App\Domains\Inbox\Actions;

use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use App\Models\User;

class CaptureInboxItem
{
    public function handle(Household $household, User $creator, string $text): InboxItem
    {
        $item = new InboxItem(['raw_text' => $text]);
        $item->household()->associate($household);
        $item->forceFill(['created_by' => $creator->id])->save();

        return $item;
    }
}
