<?php

namespace App\Domains\Reminders\Actions;

use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Jobs\DeliverReminder;
use App\Domains\Reminders\Models\Reminder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DispatchDueReminders
{
    public const int BATCH = 200;

    /** A claim older than this is treated as lost and released. */
    public const int STALE_AFTER_MINUTES = 15;

    /**
     * Claim due reminders and queue one delivery job per reminder. Safe to run concurrently.
     *
     * @return int the number of reminders queued
     */
    public function handle(): int
    {
        Reminder::query()
            ->where('status', ReminderStatus::Queued)
            ->where('claimed_at', '<', now()->subMinutes(self::STALE_AFTER_MINUTES))
            ->update(['status' => ReminderStatus::Pending, 'claim_token' => null, 'claimed_at' => null]);

        $token = (string) Str::ulid();

        $ids = DB::transaction(function () use ($token): array {
            $ids = Reminder::query()
                ->where('status', ReminderStatus::Pending)
                ->where('scheduled_at', '<=', now())
                ->orderBy('scheduled_at')
                ->limit(self::BATCH)
                ->lock('for update skip locked')
                ->pluck('id')
                ->all();

            Reminder::query()->whereKey($ids)->update([
                'status' => ReminderStatus::Queued,
                'claim_token' => $token,
                'claimed_at' => now(),
            ]);

            return $ids;
        });

        foreach ($ids as $id) {
            DeliverReminder::dispatch($id, $token);
        }

        return count($ids);
    }
}
