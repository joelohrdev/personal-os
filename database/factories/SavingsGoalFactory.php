<?php

namespace Database\Factories;

use App\Domains\Finance\Models\SavingsGoal;
use App\Domains\Identity\Models\Household;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavingsGoal>
 */
class SavingsGoalFactory extends Factory
{
    protected $model = SavingsGoal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'name' => 'Emergency fund',
            'target_amount' => '5000.00',
            'currency' => 'USD',
        ];
    }
}
