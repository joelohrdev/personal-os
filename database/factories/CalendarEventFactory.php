<?php

namespace Database\Factories;

use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalendarEvent>
 */
class CalendarEventFactory extends Factory
{
    protected $model = CalendarEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'calendar_id' => Calendar::factory(),
            'household_id' => fn (array $attributes) => Calendar::query()->whereKey($attributes['calendar_id'])->firstOrFail()->getAttribute('household_id'),
            'title' => fake()->sentence(3),
            'all_day' => false,
            'starts_at' => '2026-12-10 15:00:00',
            'ends_at' => '2026-12-10 16:00:00',
            'local_start_date' => '2026-12-10',
            'local_end_date' => '2026-12-10',
            'timezone' => 'America/Chicago',
        ];
    }

    public function allDay(string $from, ?string $to = null): static
    {
        return $this->state([
            'all_day' => true,
            'starts_at' => null,
            'ends_at' => null,
            'local_start_date' => $from,
            'local_end_date' => $to ?? $from,
        ]);
    }
}
