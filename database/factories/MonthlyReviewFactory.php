<?php

namespace Database\Factories;

use App\Domains\Reviews\Models\MonthlyReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonthlyReview>
 */
class MonthlyReviewFactory extends Factory
{
    protected $model = MonthlyReview::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'month_start' => '2026-11-01',
        ];
    }
}
