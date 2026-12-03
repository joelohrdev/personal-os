<?php

namespace Database\Factories;

use App\Domains\Identity\Models\Household;
use App\Domains\Meals\Models\Recipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recipe>
 */
class RecipeFactory extends Factory
{
    protected $model = Recipe::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'title' => 'Tomato pasta',
            'ingredients' => "Pasta\nTinned tomatoes\nGarlic",
        ];
    }
}
