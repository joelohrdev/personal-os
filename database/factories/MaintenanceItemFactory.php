<?php

namespace Database\Factories;

use App\Domains\Household\Models\Asset;
use App\Domains\Household\Models\MaintenanceItem;
use App\Domains\Tasks\Enums\RecurrenceMode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceItem>
 */
class MaintenanceItemFactory extends Factory
{
    protected $model = MaintenanceItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'household_id' => fn (array $attributes) => Asset::query()->whereKey($attributes['asset_id'])->firstOrFail()->getAttribute('household_id'),
            'title' => 'Replace furnace filter',
            'recurrence_rule' => 'FREQ=MONTHLY;INTERVAL=3',
            'mode' => RecurrenceMode::Fixed,
            'starts_on' => '2026-12-01',
            'due_on' => '2026-12-01',
        ];
    }
}
