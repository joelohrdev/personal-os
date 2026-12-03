<?php

namespace Database\Factories;

use App\Domains\Identity\Models\Household;
use App\Domains\Journal\Models\JournalEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalEntry>
 */
class JournalEntryFactory extends Factory
{
    protected $model = JournalEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'user_id' => fn (array $attributes) => Household::query()->whereKey($attributes['household_id'])->firstOrFail()->getAttribute('owner_user_id'),
            'local_date' => '2026-12-01',
            'body' => fake()->paragraph(),
        ];
    }
}
