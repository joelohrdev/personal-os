<?php

namespace App\Domains\Reminders\Actions;

use App\Domains\Identity\Models\Household;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

class ScheduleReminder
{
    /**
     * Scheduling the same reminder twice keeps one row.
     */
    public function handle(Household $household, User $recipient, Model $subject, string $title, CarbonImmutable $at): Reminder
    {
        $at = $at->utc()->startOfMinute();
        $key = implode(':', [$subject->getMorphClass(), $subject->getKey(), $recipient->id, $at->format('YmdHi')]);

        $reminder = Reminder::query()->createOrFirst(['deduplication_key' => $key], [
            'household_id' => $household->id,
            'recipient_user_id' => $recipient->id,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'title' => $title,
            'scheduled_at' => $at,
        ]);

        if ($reminder->status === ReminderStatus::Cancelled) {
            $reminder->forceFill(['status' => ReminderStatus::Pending, 'title' => $title])->save();
        }

        return $reminder;
    }
}
