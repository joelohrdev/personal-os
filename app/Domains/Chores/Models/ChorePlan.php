<?php

namespace App\Domains\Chores\Models;

use App\Domains\Chores\Enums\PlanSource;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One week of chores, Monday to Sunday, made by AI or spread evenly.
 *
 * @property int $id
 * @property int $household_id
 * @property Carbon $week_start
 * @property PlanSource $source
 * @property string|null $summary
 * @property int|null $created_by
 */
#[UsePolicy(HouseholdRecordPolicy::class)]
class ChorePlan extends Model
{
    use BelongsToHousehold;

    /**
     * @return HasMany<ChorePlanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ChorePlanItem::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'source' => PlanSource::class,
        ];
    }
}
