<?php

namespace Database\Factories;

use App\Domains\Reminders\Models\Reminder;
use App\Domains\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Reminder>
 */
class ReminderFactory extends Factory
{
    protected $model = Reminder::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject_type' => 'task',
            'subject_id' => Task::factory(),
            'household_id' => fn (array $attributes) => Task::query()->whereKey($attributes['subject_id'])->firstOrFail()->getAttribute('household_id'),
            'recipient_user_id' => fn (array $attributes) => Task::query()->whereKey($attributes['subject_id'])->firstOrFail()->creator_id,
            'title' => fake()->sentence(3),
            'scheduled_at' => now()->subMinute(),
            'deduplication_key' => (string) Str::ulid(),
        ];
    }
}
