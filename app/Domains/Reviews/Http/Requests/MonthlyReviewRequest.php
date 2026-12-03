<?php

namespace App\Domains\Reviews\Http\Requests;

use App\Domains\Reviews\Enums\ReviewStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MonthlyReviewRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(ReviewStatus::class)],
            'save_snapshot' => ['nullable', 'boolean'],
        ];
    }

    public function status(): ReviewStatus
    {
        return ReviewStatus::from($this->string('status')->toString());
    }
}
