<?php

namespace Database\Factories;

use App\Domains\Reviews\Enums\ReviewType;
use App\Domains\Reviews\Models\DailyReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyReview>
 */
class DailyReviewFactory extends Factory
{
    protected $model = DailyReview::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'local_date' => '2026-12-03',
            'type' => ReviewType::Morning,
            'mood' => 3,
            'energy' => 3,
        ];
    }
}
