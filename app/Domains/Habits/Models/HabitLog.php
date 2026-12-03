<?php

namespace App\Domains\Habits\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $habit_id
 * @property Carbon $local_date
 * @property string $value
 * @property string|null $notes
 */
#[Fillable(['local_date', 'value', 'notes'])]
class HabitLog extends Model
{
    /**
     * @return BelongsTo<Habit, $this>
     */
    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['local_date' => 'date:Y-m-d', 'value' => 'decimal:2'];
    }
}
