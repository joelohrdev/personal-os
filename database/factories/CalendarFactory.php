<?php

namespace Database\Factories;

use App\Domains\Calendar\Models\Calendar;
use App\Domains\Identity\Models\Household;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Calendar>
 */
class CalendarFactory extends Factory
{
    protected $model = Calendar::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'name' => fake()->unique()->words(2, true),
            'color' => '#2563eb',
            'timezone' => 'America/Chicago',
        ];
    }
}
