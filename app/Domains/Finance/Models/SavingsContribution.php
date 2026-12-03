<?php

namespace App\Domains\Finance\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Money put toward a savings goal, or taken out of it when negative.
 *
 * @property int $id
 * @property int $savings_goal_id
 * @property numeric-string $amount
 * @property Carbon $contributed_on
 * @property string|null $notes
 * @property int|null $recorded_by
 * @property-read SavingsGoal $goal
 */
#[Fillable(['amount', 'contributed_on', 'notes', 'recorded_by'])]
class SavingsContribution extends Model
{
    /**
     * @return BelongsTo<SavingsGoal, $this>
     */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(SavingsGoal::class, 'savings_goal_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'contributed_on' => 'date:Y-m-d',
        ];
    }
}
