<?php

namespace Database\Factories;

use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    protected $model = Task::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'creator_id' => fn (array $attributes): int => Household::query()->whereKey($attributes['household_id'])->firstOrFail()->owner_user_id,
            'title' => fake()->sentence(3),
            'status' => TaskStatus::Next,
        ];
    }
}
