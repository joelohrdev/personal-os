<?php

namespace App\Domains\Tasks\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $task_id
 * @property string $occurrence_key
 * @property Carbon $completed_at
 * @property int|null $completed_by
 */
#[Fillable(['occurrence_key', 'completed_at', 'completed_by'])]
class TaskCompletion extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }
}
