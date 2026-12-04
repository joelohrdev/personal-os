<?php

namespace Database\Factories;

use App\Domains\Chores\Models\Room;
use App\Domains\Identity\Models\Household;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'name' => fake()->randomElement(['Kitchen', 'Bathroom', 'Living room', 'Bedroom', 'Hallway', 'Office']),
            'tasks' => null,
            'times_per_week' => null,
            'minutes' => null,
        ];
    }
}
