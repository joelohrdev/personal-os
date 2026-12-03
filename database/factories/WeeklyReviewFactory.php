<?php

namespace Database\Factories;

use App\Domains\Reviews\Models\WeeklyReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeeklyReview>
 */
class WeeklyReviewFactory extends Factory
{
    protected $model = WeeklyReview::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'week_start' => '2026-11-30',
        ];
    }
}
