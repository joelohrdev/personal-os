<?php

namespace App\Domains\Goals\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $goal_id
 * @property string $title
 * @property Carbon|null $due_on
 * @property Carbon|null $completed_at
 * @property int $position
 * @property-read Goal $goal
 */
#[Fillable(['title', 'due_on', 'position'])]
class GoalMilestone extends Model
{
    /**
     * @return BelongsTo<Goal, $this>
     */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['due_on' => 'date:Y-m-d', 'completed_at' => 'datetime'];
    }
}
