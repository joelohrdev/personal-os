<?php

namespace App\Domains\Meals\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use App\Domains\Meals\Enums\MealSlot;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A meal planned for a day: a saved recipe or just a name ("Leftovers", "Eating out").
 *
 * @property int $id
 * @property int $household_id
 * @property Carbon $planned_on
 * @property MealSlot $slot
 * @property int|null $recipe_id
 * @property string $title
 * @property string|null $notes
 * @property-read Recipe|null $recipe
 */
#[Fillable(['planned_on', 'slot', 'recipe_id', 'title', 'notes'])]
#[UsePolicy(HouseholdRecordPolicy::class)]
class MealPlanEntry extends Model
{
    use BelongsToHousehold;

    /**
     * @return BelongsTo<Recipe, $this>
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'planned_on' => 'date:Y-m-d',
            'slot' => MealSlot::class,
        ];
    }
}
