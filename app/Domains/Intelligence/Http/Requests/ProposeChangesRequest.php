<?php

namespace App\Domains\Intelligence\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class ProposeChangesRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'request' => ['required', 'string', 'max:2000'],
        ];
    }
}
