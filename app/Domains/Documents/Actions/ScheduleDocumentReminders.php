<?php

namespace App\Domains\Documents\Actions;

use App\Domains\Documents\Models\Document;
use App\Domains\Reminders\Actions\ScheduleReminder;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use Carbon\CarbonImmutable;

/**
 * Remind the household owner at 09:00 local time 60, 30 and 7 days before a document expires.
 * Reminders for a changed or cleared date are cancelled. Safe to run repeatedly.
 */
class ScheduleDocumentReminders
{
    /** @var list<int> */
    public const array LEAD_DAYS = [60, 30, 7];

    public function __construct(private ScheduleReminder $scheduleReminder) {}

    public function handle(Document $document): void
    {
        $household = $document->household;
        $owner = $household->owner;
        $keep = [];

        if ($document->expires_on !== null) {
            foreach (self::LEAD_DAYS as $days) {
                $at = CarbonImmutable::parse($document->expires_on->toDateString().' 09:00', $owner->displayTimezone())->subDays($days);

                if ($at->isFuture()) {
                    $title = sprintf('%s expires %s', $document->title, $document->expires_on->toFormattedDateString());
                    $keep[] = $this->scheduleReminder->handle($household, $owner, $document, $title, $at)->id;
                }
            }
        }

        $this->cancelPending($document, $keep);
    }

    /**
     * @param  list<int>  $keep
     */
    public function cancelPending(Document $document, array $keep = []): void
    {
        Reminder::query()
            ->where('subject_type', $document->getMorphClass())
            ->where('subject_id', $document->id)
            ->where('status', ReminderStatus::Pending)
            ->whereNotIn('id', $keep)
            ->update(['status' => ReminderStatus::Cancelled]);
    }

    /**
     * Daily catch-up for every document that has not expired yet.
     */
    public function handleAll(): void
    {
        Document::query()->where('expires_on', '>=', today()->toDateString())
            ->with('household.owner')
            ->chunkById(100, function ($documents) {
                foreach ($documents as $document) {
                    $this->handle($document);
                }
            });
    }
}
