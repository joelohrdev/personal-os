<?php

namespace App\Domains\Finance\Http\Requests;

use App\Domains\Finance\Models\Bill;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;

/**
 * Recording a payment the household already made. Authorizes first.
 */
class BillPaymentRequest extends HouseholdFormRequest
{
    public function authorize(): bool
    {
        $bill = $this->route('bill');
        abort_unless($bill instanceof Bill, 404);
        Gate::authorize('update', $bill);

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => MoneyRules::amount(),
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$this->user()->localDate()],
            'notes' => MoneyRules::text(5000),
        ];
    }
}
