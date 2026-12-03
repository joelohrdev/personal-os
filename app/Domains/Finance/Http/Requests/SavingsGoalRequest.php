<?php

namespace App\Domains\Finance\Http\Requests;

use App\Domains\Finance\Models\SavingsGoal;
use App\Domains\Finance\Rules\NoCardNumber;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;

/**
 * Adding or changing a savings goal. Authorizes first.
 */
class SavingsGoalRequest extends HouseholdFormRequest
{
    public function authorize(): bool
    {
        $goal = $this->route('savingsGoal');

        if ($goal instanceof SavingsGoal) {
            Gate::authorize('update', $goal);
        } else {
            Gate::authorize('create', SavingsGoal::class);
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['currency' => strtoupper(trim((string) $this->input('currency')))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', new NoCardNumber],
            'target_amount' => MoneyRules::amount('0.01'),
            'currency' => MoneyRules::currency(),
            'target_on' => ['nullable', 'date_format:Y-m-d'],
            'notes' => MoneyRules::text(5000),
            'archived' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function goalAttributes(): array
    {
        return [
            ...$this->safe()->only('name', 'target_amount', 'currency', 'notes'),
            'target_on' => $this->filled('target_on') ? $this->string('target_on')->toString() : null,
        ];
    }
}
