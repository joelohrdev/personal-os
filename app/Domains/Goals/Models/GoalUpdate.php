<?php

namespace App\Domains\Goals\Models;

use App\Domains\Goals\Enums\GoalStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One entry in a goal's history. Entries are never edited.
 *
 * @property int $id
 * @property int $goal_id
 * @property int|null $user_id
 * @property string|null $value
 * @property int|null $progress
 * @property GoalStatus|null $status
 * @property string|null $note
 * @property Carbon $recorded_at
 */
#[Fillable(['user_id', 'value', 'progress', 'status', 'note', 'recorded_at'])]
class GoalUpdate extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<Goal, $this>
     */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'progress' => 'integer',
            'status' => GoalStatus::class,
            'recorded_at' => 'datetime',
        ];
    }
}
