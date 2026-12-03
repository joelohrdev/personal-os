<?php

namespace App\Domains\Household\Actions;

use App\Domains\Household\Enums\RenewalKind;
use App\Domains\Household\Models\Asset;
use App\Domains\Reminders\Actions\ScheduleReminder;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use Carbon\CarbonImmutable;

/**
 * Keep the household owner's renewal reminders in step with an asset's dates: one at 09:00
 * local time 30 days before and one 7 days before each warranty, registration or insurance end.
 * Reminders for dates that changed or were cleared are cancelled. Safe to run repeatedly.
 */
class ScheduleRenewalReminders
{
    /** @var list<int> */
    public const array LEAD_DAYS = [30, 7];

    public function __construct(private ScheduleReminder $scheduleReminder) {}

    public function handle(Asset $asset): void
    {
        $household = $asset->household;
        $owner = $household->owner;
        $timezone = $owner->displayTimezone();
        $keep = [];

        if ($asset->archived_at === null) {
            foreach (RenewalKind::cases() as $kind) {
                $date = $asset->getAttribute($kind->column());

                if ($date === null) {
                    continue;
                }

                foreach (self::LEAD_DAYS as $days) {
                    $at = CarbonImmutable::parse($date->toDateString().' 09:00', $timezone)->subDays($days);

                    if ($at->isPast()) {
                        continue;
                    }

                    $title = sprintf('%s for %s ends %s', $kind->label(), $asset->name, $date->toFormattedDateString());
                    $keep[] = $this->scheduleReminder->handle($household, $owner, $asset, $title, $at)->id;
                }
            }
        }

        Reminder::query()
            ->where('subject_type', $asset->getMorphClass())
            ->where('subject_id', $asset->id)
            ->where('status', ReminderStatus::Pending)
            ->whereNotIn('id', $keep)
            ->update(['status' => ReminderStatus::Cancelled]);
    }

    /**
     * Daily catch-up for every asset with a renewal date ahead.
     */
    public function handleAll(): void
    {
        Asset::query()->whereNull('archived_at')
            ->where(function ($query) {
                foreach (RenewalKind::cases() as $kind) {
                    $query->orWhere($kind->column(), '>=', today()->toDateString());
                }
            })
            ->with('household.owner')
            ->chunkById(100, function ($assets) {
                foreach ($assets as $asset) {
                    $this->handle($asset);
                }
            });
    }
}
