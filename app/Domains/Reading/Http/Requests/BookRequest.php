<?php

namespace App\Domains\Reading\Http\Requests;

use App\Domains\Reading\Enums\BookStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::enum(BookStatus::class)],
            'cover_url' => ['sometimes', 'nullable', 'url:https', 'max:2048'],
        ];
    }
}
