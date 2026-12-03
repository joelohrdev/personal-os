<?php

namespace App\Domains\Family\Http\Requests;

use App\Domains\Family\Enums\Relationship;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class FamilyMemberRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'relationship' => ['required', Rule::enum(Relationship::class)],
            'birthday' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'color' => ['required', 'hex_color'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('household_memberships', 'user_id')->where('household_id', $this->household()->id),
                Rule::unique('family_members', 'user_id')->where('household_id', $this->household()->id)->ignore($this->route('member')),
            ],
        ];
    }
}
