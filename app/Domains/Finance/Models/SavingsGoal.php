<?php

namespace App\Domains\Finance\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Database\Factories\SavingsGoalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A savings target. The saved amount is the sum of its contributions, in the goal's currency.
 *
 * @property int $id
 * @property int $household_id
 * @property string $name
 * @property numeric-string $target_amount
 * @property string $currency
 * @property Carbon|null $target_on
 * @property string|null $notes
 * @property Carbon|null $archived_at
 */
#[Fillable(['name', 'target_amount', 'currency', 'target_on', 'notes'])]
#[UseFactory(SavingsGoalFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class SavingsGoal extends Model
{
    /** @use HasFactory<SavingsGoalFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @return HasMany<SavingsContribution, $this>
     */
    public function contributions(): HasMany
    {
        return $this->hasMany(SavingsContribution::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'target_on' => 'date:Y-m-d',
            'archived_at' => 'datetime',
        ];
    }
}
