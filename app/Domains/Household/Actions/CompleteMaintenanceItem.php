<?php

namespace App\Domains\Household\Actions;

use App\Domains\Household\Models\MaintenanceItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CompleteMaintenanceItem
{
    /**
     * Log the current occurrence once and move the item to its next due date.
     *
     * @param  array{completed_on: string, cost?: string|null, provider?: string|null, mileage?: int|null, notes?: string|null}  $details
     * @param  string|null  $occurrence  the due date the user saw, so a repeated request is ignored
     */
    public function handle(MaintenanceItem $item, User $actor, array $details, ?string $occurrence = null): void
    {
        DB::transaction(function () use ($item, $actor, $details, $occurrence): void {
            $locked = MaintenanceItem::query()->lockForUpdate()->findOrFail($item->id);
            $currentDue = $locked->due_on?->toDateString();

            if ($currentDue === null || ($occurrence !== null && $occurrence !== $currentDue) || $locked->logs()->where('occurrence_key', $currentDue)->exists()) {
                return;
            }

            $locked->logs()->create([
                ...$details,
                'occurrence_key' => $currentDue,
                'completed_by' => $actor->id,
                'provider' => $details['provider'] ?? $locked->provider,
            ]);

            $locked->forceFill(['due_on' => $locked->nextDueAfter($currentDue, $details['completed_on'])])->save();
        });

        $item->refresh();
    }
}
