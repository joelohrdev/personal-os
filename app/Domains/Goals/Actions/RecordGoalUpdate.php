<?php

namespace App\Domains\Goals\Actions;

use App\Domains\Goals\Enums\GoalStatus;
use App\Domains\Goals\Models\Goal;
use App\Domains\Goals\Models\GoalUpdate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordGoalUpdate
{
    /**
     * Add a history entry and carry its value, percentage and status onto the goal.
     *
     * @param  array{value?: numeric-string|int|float|null, progress?: int|null, status?: string|null, note?: string|null}  $data
     */
    public function handle(Goal $goal, User $user, array $data): GoalUpdate
    {
        return DB::transaction(function () use ($goal, $user, $data): GoalUpdate {
            $status = isset($data['status']) ? GoalStatus::from($data['status']) : null;

            $update = $goal->updates()->create([
                'user_id' => $user->id,
                'value' => $data['value'] ?? null,
                'progress' => $data['progress'] ?? null,
                'status' => $status,
                'note' => isset($data['note']) ? trim($data['note']) : null,
                'recorded_at' => now(),
            ]);

            $goal->forceFill(array_filter([
                'current_value' => $data['value'] ?? null,
                'progress' => $data['progress'] ?? null,
                'status' => $status,
            ], fn (mixed $value): bool => $value !== null))->save();

            return $update;
        });
    }
}
