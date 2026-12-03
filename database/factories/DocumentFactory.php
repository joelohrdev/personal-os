<?php

namespace Database\Factories;

use App\Domains\Documents\Enums\DocumentCategory;
use App\Domains\Documents\Models\Document;
use App\Domains\Identity\Models\Household;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'title' => fake()->words(3, true),
            'category' => DocumentCategory::Other,
            'original_name' => 'file.pdf',
            'path' => fn (array $attributes) => sprintf('households/%d/documents/%s.pdf', $attributes['household_id'], Str::uuid()),
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ];
    }
}
