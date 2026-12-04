<?php

namespace Database\Factories;

use App\Domains\Identity\Models\Household;
use App\Domains\Reading\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    protected $model = Book::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'user_id' => fn (array $attributes) => Household::query()->whereKey($attributes['household_id'])->firstOrFail()->getAttribute('owner_user_id'),
            'title' => fake()->sentence(3, false),
            'author' => fake()->name(),
            'status' => 'reading',
        ];
    }
}
