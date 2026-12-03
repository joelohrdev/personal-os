<?php

namespace App\Domains\Household\Actions;

use App\Domains\Household\Models\MaintenanceItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CompleteMaintenanceItem
{
    /**
     * Log the current occurrence once and move the item to its next due date and mileage.
     *
     * A mileage given with the log is also recorded on the asset. The next mileage threshold
     * counts from the mileage at the service, or from the old threshold if none was given.
     *
     * @param  array{completed_on: string, cost?: string|null, provider?: string|null, mileage?: int|null, notes?: string|null}  $details
     * @param  string|null  $occurrence  the due date the user saw, so a repeated request is ignored
     */
    public function handle(MaintenanceItem $item, User $actor, array $details, ?string $occurrence = null): void
    {
        DB::transaction(function () use ($item, $actor, $details, $occurrence): void {
            $locked = MaintenanceItem::query()->lockForUpdate()->findOrFail($item->id);
            $currentDue = $locked->due_on?->toDateString();

            if (! $locked->isScheduled() || ($occurrence !== null && $occurrence !== $currentDue)) {
                return;
            }

            // Mileage-only items have no due date, so their log is keyed by the day the work was done.
            $key = $currentDue ?? $details['completed_on'];

            if ($locked->logs()->where('occurrence_key', $key)->exists()) {
                return;
            }

            $locked->logs()->create([
                ...$details,
                'occurrence_key' => $key,
                'completed_by' => $actor->id,
                'provider' => $details['provider'] ?? $locked->provider,
            ]);

            $mileage = $details['mileage'] ?? null;

            if ($mileage !== null) {
                $locked->asset->recordMileage($mileage, $details['completed_on'], $actor->id, $locked->title);
            }

            $locked->forceFill([
                'due_on' => $currentDue === null ? null : $locked->nextDueAfter($currentDue, $details['completed_on']),
                'due_mileage' => $locked->mileage_interval === null ? $locked->due_mileage : ($mileage ?? $locked->due_mileage ?? 0) + $locked->mileage_interval,
            ])->save();
        });

        $item->refresh();
    }
}
