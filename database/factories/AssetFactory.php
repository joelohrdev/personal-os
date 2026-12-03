<?php

namespace Database\Factories;

use App\Domains\Household\Enums\AssetType;
use App\Domains\Household\Models\Asset;
use App\Domains\Identity\Models\Household;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    protected $model = Asset::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'type' => AssetType::Home,
            'name' => 'House',
        ];
    }
}
