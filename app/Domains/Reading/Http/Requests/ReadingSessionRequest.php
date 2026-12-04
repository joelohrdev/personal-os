<?php

namespace App\Domains\Reading\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReadingSessionRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'read_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$this->user()?->localDate()],
        ];
    }
}
