<?php

namespace App\Domains\Household\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CompleteMaintenanceRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'completed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$this->user()->localDate()],
            'cost' => ['nullable', 'decimal:0,2', 'min:0', 'max:99999999'],
            'provider' => ['nullable', 'string', 'max:255'],
            'mileage' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'occurrence' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array{completed_on: string, cost?: string|null, provider?: string|null, mileage?: int|null, notes?: string|null}
     */
    public function details(): array
    {
        return [
            'completed_on' => $this->string('completed_on')->toString(),
            'cost' => $this->filled('cost') ? $this->string('cost')->toString() : null,
            'provider' => $this->filled('provider') ? $this->string('provider')->toString() : null,
            'mileage' => $this->filled('mileage') ? $this->integer('mileage') : null,
            'notes' => $this->filled('notes') ? $this->string('notes')->toString() : null,
        ];
    }
}
