<?php

namespace App\Domains\Meals\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Database\Factories\RecipeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A household recipe. Ingredients are one per line so they can go straight onto a shopping list.
 *
 * @property int $id
 * @property int $household_id
 * @property string $title
 * @property string|null $ingredients
 * @property string|null $instructions
 * @property int|null $servings
 * @property int|null $prep_minutes
 * @property string|null $source_url
 * @property string|null $notes
 */
#[Fillable(['title', 'ingredients', 'instructions', 'servings', 'prep_minutes', 'source_url', 'notes'])]
#[UseFactory(RecipeFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class Recipe extends Model
{
    /** @use HasFactory<RecipeFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * Non-empty ingredient lines, trimmed, with list bullets removed.
     *
     * @return list<string>
     */
    public function ingredientLines(): array
    {
        $lines = preg_split('/\R/', (string) $this->ingredients) ?: [];

        return array_values(array_filter(
            array_map(fn (string $line): string => trim(preg_replace('/^\s*(?:[-*•]|\d+[.)])\s+/u', '', $line) ?? ''), $lines),
            fn (string $line): bool => $line !== '',
        ));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'servings' => 'integer',
            'prep_minutes' => 'integer',
        ];
    }
}
