<?php

namespace Database\Factories;

use App\Domains\Habits\Models\Habit;
use App\Domains\Identity\Models\Household;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Habit>
 */
class HabitFactory extends Factory
{
    protected $model = Habit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'user_id' => fn (array $attributes) => Household::query()->whereKey($attributes['household_id'])->firstOrFail()->getAttribute('owner_user_id'),
            'name' => fake()->words(2, true),
            'starts_on' => '2026-11-01',
        ];
    }
}
