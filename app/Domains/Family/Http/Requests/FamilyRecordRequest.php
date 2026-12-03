<?php

namespace App\Domains\Family\Http\Requests;

use App\Domains\Family\Enums\GiftStatus;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Validates contacts, important dates, gift ideas and check-ins; the route name says which.
 */
class FamilyRecordRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $member = ['nullable', 'integer', $this->inHousehold('family_members')];

        return match ($this->route()?->getName()) {
            'family.contacts.store' => [
                'family_member_id' => $member,
                'name' => ['required', 'string', 'max:255'],
                'relationship' => ['nullable', 'string', 'max:100'],
                'phone' => ['nullable', 'string', 'max:50', 'required_without:email'],
                'email' => ['nullable', 'email', 'max:255'],
                'is_emergency' => ['boolean'],
                'notes' => ['nullable', 'string', 'max:2000'],
            ],
            'family.dates.store' => [
                'family_member_id' => $member,
                'title' => ['required', 'string', 'max:255'],
                'date' => ['required', 'date_format:Y-m-d'],
                'year_known' => ['boolean'],
            ],
            'family.gifts.store' => [
                'family_member_id' => ['required', 'integer', $this->inHousehold('family_members')],
                'idea' => ['required', 'string', 'max:255'],
                'occasion' => ['nullable', 'string', 'max:100'],
                'url' => ['nullable', 'url:http,https', 'max:2000'],
            ],
            'family.gifts.update' => [
                'status' => ['required', Rule::enum(GiftStatus::class)],
            ],
            'family.check-ins.store' => [
                'every_days' => ['required', 'integer', 'between:1,365'],
            ],
            default => [],
        };
    }
}
