<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Models\Bill;
use App\Domains\Reminders\Actions\ScheduleReminder;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use Carbon\CarbonImmutable;

/**
 * Keep the household owner's reminder for a bill's next due date: 09:00 owner-local time,
 * the bill's chosen number of days ahead. Reminders for dates that moved are cancelled.
 */
class ScheduleBillReminders
{
    public function __construct(private ScheduleReminder $scheduleReminder) {}

    public function handle(Bill $bill): void
    {
        $household = $bill->household;
        $owner = $household->owner;
        $keep = [];

        if ($bill->cancelled_at === null && $bill->next_due_on !== null) {
            $at = CarbonImmutable::parse($bill->next_due_on->toDateString().' 09:00', $owner->displayTimezone())->subDays($bill->remind_days_before);

            if ($at->isFuture()) {
                $title = sprintf('%s: %s %s due %s', $bill->name, $bill->amount, $bill->currency, $bill->next_due_on->toFormattedDateString());
                $keep[] = $this->scheduleReminder->handle($household, $owner, $bill, $title, $at)->id;
            }
        }

        $this->cancelPending($bill, $keep);
    }

    /**
     * @param  list<int>  $keep
     */
    public function cancelPending(Bill $bill, array $keep = []): void
    {
        Reminder::query()
            ->where('subject_type', $bill->getMorphClass())
            ->where('subject_id', $bill->id)
            ->where('status', ReminderStatus::Pending)
            ->whereNotIn('id', $keep)
            ->update(['status' => ReminderStatus::Cancelled]);
    }

    /**
     * Daily catch-up for every active bill with a due date ahead.
     */
    public function handleAll(): void
    {
        Bill::query()->active()->where('next_due_on', '>=', today()->toDateString())
            ->with('household.owner')
            ->chunkById(100, function ($bills) {
                foreach ($bills as $bill) {
                    $this->handle($bill);
                }
            });
    }
}
