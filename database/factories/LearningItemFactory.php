<?php

namespace Database\Factories;

use App\Domains\Identity\Models\Household;
use App\Domains\Journal\Models\LearningItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningItem>
 */
class LearningItemFactory extends Factory
{
    protected $model = LearningItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'user_id' => fn (array $attributes) => Household::query()->whereKey($attributes['household_id'])->firstOrFail()->getAttribute('owner_user_id'),
            'title' => fake()->sentence(4),
        ];
    }
}
