<?php

namespace App\Domains\Finance\Http\Requests;

use App\Domains\Finance\Models\SavingsGoal;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;

/**
 * Money added to a goal, or taken out when negative. Authorizes first.
 */
class SavingsContributionRequest extends HouseholdFormRequest
{
    public function authorize(): bool
    {
        $goal = $this->route('savingsGoal');
        abort_unless($goal instanceof SavingsGoal, 404);
        Gate::authorize('update', $goal);

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'decimal:0,2', 'min:-'.MoneyRules::MAX, 'max:'.MoneyRules::MAX, function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && is_numeric($value) && bccomp($value, '0', 2) === 0) {
                    $fail(__('Enter an amount other than zero.'));
                }
            }],
            'contributed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$this->user()->localDate()],
            'notes' => MoneyRules::text(5000),
        ];
    }
}
