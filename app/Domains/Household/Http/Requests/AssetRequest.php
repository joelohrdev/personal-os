<?php

namespace App\Domains\Household\Http\Requests;

use App\Domains\Household\Enums\AssetType;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class AssetRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(AssetType::class)],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:128'],
            'location' => ['nullable', 'string', 'max:255'],
            'purchased_on' => ['nullable', 'date_format:Y-m-d'],
            'purchase_price' => ['nullable', 'decimal:0,2', 'min:0', 'max:99999999'],
            'warranty_expires_on' => ['nullable', 'date_format:Y-m-d'],
            'warranty_provider' => ['nullable', 'string', 'max:255'],
            'license_plate' => ['nullable', 'string', 'max:32'],
            'vin' => ['nullable', 'string', 'max:32'],
            'registration_expires_on' => ['nullable', 'date_format:Y-m-d'],
            'insurance_provider' => ['nullable', 'string', 'max:255'],
            'insurance_expires_on' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
