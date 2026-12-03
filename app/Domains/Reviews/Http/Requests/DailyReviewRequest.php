<?php

namespace App\Domains\Reviews\Http\Requests;

use App\Domains\Reviews\Enums\ReviewStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DailyReviewRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mood' => ['nullable', 'integer', 'between:1,5'],
            'energy' => ['nullable', 'integer', 'between:1,5'],
            'stress' => ['nullable', 'integer', 'between:1,5'],
            'sleep_quality' => ['nullable', 'integer', 'between:1,5'],
            'sleep_hours' => ['nullable', 'numeric', 'between:0,24'],
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(ReviewStatus::class)],
        ];
    }

    public function status(): ReviewStatus
    {
        return ReviewStatus::from($this->string('status')->toString());
    }
}
