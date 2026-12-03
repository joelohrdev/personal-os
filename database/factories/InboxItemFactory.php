<?php

namespace Database\Factories;

use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InboxItem>
 */
class InboxItemFactory extends Factory
{
    protected $model = InboxItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'created_by' => fn (array $attributes): int => Household::query()->whereKey($attributes['household_id'])->firstOrFail()->owner_user_id,
            'raw_text' => fake()->sentence(),
        ];
    }
}
