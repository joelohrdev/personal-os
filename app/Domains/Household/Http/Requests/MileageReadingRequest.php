<?php

namespace App\Domains\Household\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class MileageReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('asset'));

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mileage' => ['required', 'integer', 'between:0,10000000'],
            'recorded_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$this->user()->localDate()],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
