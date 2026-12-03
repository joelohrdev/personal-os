<?php

namespace App\Domains\Meals\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use App\Domains\Meals\Enums\MealSlot;
use App\Domains\Meals\Models\MealPlanEntry;
use App\Domains\Meals\Models\Recipe;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Planning a meal: one of the household's recipes, or just a name.
 */
class MealPlanEntryRequest extends HouseholdFormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('create', MealPlanEntry::class);

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'planned_on' => ['required', 'date_format:Y-m-d'],
            'slot' => ['required', Rule::enum(MealSlot::class)],
            'recipe_id' => ['nullable', 'integer', $this->inHousehold('recipes')],
            'title' => ['nullable', 'required_without:recipe_id', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function entryAttributes(): array
    {
        $recipe = $this->filled('recipe_id') ? Recipe::query()->find($this->integer('recipe_id')) : null;
        $title = trim($this->string('title')->toString());

        return [
            ...$this->safe()->only('planned_on', 'slot', 'notes'),
            'recipe_id' => $recipe?->id,
            'title' => $title !== '' ? $title : (string) $recipe?->title,
        ];
    }
}
