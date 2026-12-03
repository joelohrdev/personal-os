<?php

namespace App\Domains\Intelligence\Http\Requests;

use App\Domains\Intelligence\Enums\AiCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'share' => ['present', 'array'],
            'share.*' => ['string', Rule::enum(AiCategory::class)],
        ];
    }

    /**
     * @return list<AiCategory>
     */
    public function categories(): array
    {
        /** @var list<string> $values */
        $values = $this->validated('share');

        return array_map(fn (string $value): AiCategory => AiCategory::from($value), $values);
    }
}
