<?php

namespace App\Domains\Reminders\Jobs;

use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Delivers one claimed reminder. Only the claim that queued it can deliver it, so retries
 * and released claims never deliver twice.
 */
class DeliverReminder implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60];

    public function __construct(public int $reminderId, public string $claimToken) {}

    public function handle(): void
    {
        DB::transaction(function (): void {
            $reminder = $this->claimed()->lockForUpdate()->first();

            if ($reminder === null) {
                return;
            }

            // In-app delivery is the stored state itself; other channels send here.
            $reminder->forceFill(['status' => ReminderStatus::Sent, 'sent_at' => now()])->save();
        });
    }

    public function failed(?Throwable $exception): void
    {
        $this->claimed()->update(['status' => ReminderStatus::Failed]);

        Log::error('Reminder delivery failed.', ['reminder_id' => $this->reminderId, 'exception' => $exception?->getMessage()]);
    }

    /**
     * @return Builder<Reminder>
     */
    private function claimed(): Builder
    {
        return Reminder::query()
            ->whereKey($this->reminderId)
            ->where('status', ReminderStatus::Queued)
            ->where('claim_token', $this->claimToken);
    }
}
