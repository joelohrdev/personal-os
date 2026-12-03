<?php

namespace Database\Factories;

use App\Domains\Goals\Enums\GoalLevel;
use App\Domains\Goals\Models\Goal;
use App\Domains\Identity\Models\Household;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Goal>
 */
class GoalFactory extends Factory
{
    protected $model = Goal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'level' => GoalLevel::Annual,
            'title' => fake()->sentence(4),
        ];
    }
}
