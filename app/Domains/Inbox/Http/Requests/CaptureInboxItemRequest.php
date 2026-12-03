<?php

namespace App\Domains\Inbox\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class CaptureInboxItemRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['raw_text' => ['required', 'string', 'max:5000']];
    }
}
