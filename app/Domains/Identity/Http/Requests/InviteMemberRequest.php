<?php

namespace App\Domains\Identity\Http\Requests;

use App\Domains\Identity\Enums\HouseholdRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $household = $this->user()?->currentHousehold();

        return $household !== null && $this->user()->can('update', $household);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::enum(HouseholdRole::class)->except([HouseholdRole::Owner])],
        ];
    }
}
