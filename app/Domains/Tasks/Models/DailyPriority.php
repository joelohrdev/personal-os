<?php

namespace App\Domains\Tasks\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One of a user's (at most three) priorities for a local date.
 *
 * @property int $id
 * @property int $user_id
 * @property Carbon $local_date
 * @property int $position
 * @property int $task_id
 * @property-read Task $task
 */
#[Fillable(['user_id', 'local_date', 'position', 'task_id'])]
class DailyPriority extends Model
{
    public const int LIMIT = 3;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['local_date' => 'date:Y-m-d', 'position' => 'integer'];
    }
}
