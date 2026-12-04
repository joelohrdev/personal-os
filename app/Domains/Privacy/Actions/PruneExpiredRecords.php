<?php

namespace App\Domains\Privacy\Actions;

use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Shopping\Models\ShoppingListItem;

/**
 * The retention policy for short-lived records. History people keep on purpose (journals,
 * reviews, completed tasks, payments, logs) is never pruned.
 */
class PruneExpiredRecords
{
    /** Reminders that were sent or cancelled are kept this long. */
    public const int REMINDER_DAYS = 180;

    /** Ticked-off shopping items are kept this long. */
    public const int SHOPPING_ITEM_DAYS = 30;

    public function handle(): void
    {
        Reminder::query()
            ->where('status', '!=', ReminderStatus::Pending)
            ->where('scheduled_at', '<', now()->subDays(self::REMINDER_DAYS))
            ->delete();

        ShoppingListItem::query()
            ->whereNotNull('checked_at')
            ->where('checked_at', '<', now()->subDays(self::SHOPPING_ITEM_DAYS))
            ->delete();
    }
}
