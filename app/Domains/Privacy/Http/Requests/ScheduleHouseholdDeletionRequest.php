<?php

namespace App\Domains\Privacy\Http\Requests;

use App\Concerns\PasswordValidationRules;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Deleting a household is deliberate: only the owner, with their password, typing the
 * household's exact name.
 */
class ScheduleHouseholdDeletionRequest extends HouseholdFormRequest
{
    use PasswordValidationRules;

    public function authorize(): bool
    {
        Gate::authorize('update', $this->household());

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
            'confirmation' => ['required', 'string', Rule::in([$this->household()->name])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['confirmation.in' => __('Type the household name exactly as shown.')];
    }
}
