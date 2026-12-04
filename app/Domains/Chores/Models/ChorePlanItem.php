<?php

namespace App\Domains\Chores\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One room to clean on one day of a plan. The room's name is copied so the plan still reads
 * after the room is deleted.
 *
 * @property int $id
 * @property int $chore_plan_id
 * @property int|null $room_id
 * @property string $room_name
 * @property Carbon $day
 * @property string $task
 * @property Carbon|null $done_at
 * @property int|null $done_by
 * @property-read ChorePlan $plan
 */
#[Fillable(['room_id', 'room_name', 'day', 'task'])]
class ChorePlanItem extends Model
{
    /**
     * @return BelongsTo<ChorePlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(ChorePlan::class, 'chore_plan_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day' => 'date',
            'done_at' => 'datetime',
        ];
    }
}
