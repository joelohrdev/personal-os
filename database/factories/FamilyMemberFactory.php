<?php

namespace Database\Factories;

use App\Domains\Family\Enums\Relationship;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Identity\Models\Household;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FamilyMember>
 */
class FamilyMemberFactory extends Factory
{
    protected $model = FamilyMember::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'name' => fake()->firstName(),
            'relationship' => Relationship::Child,
            'color' => '#2563eb',
        ];
    }
}
