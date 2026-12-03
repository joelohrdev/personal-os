<?php

namespace App\Domains\Finance\Http\Requests;

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\RecurrenceFrequency;
use App\Domains\Finance\Enums\BillKind;
use App\Domains\Finance\Models\Bill;
use App\Domains\Finance\Rules\NoCardNumber;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Adding or changing a bill. Authorizes first, so someone else's bill is a 404.
 */
class BillRequest extends HouseholdFormRequest
{
    public function authorize(): bool
    {
        $bill = $this->route('bill');

        if ($bill instanceof Bill) {
            Gate::authorize('update', $bill);
        } else {
            Gate::authorize('create', Bill::class);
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
            'kind' => ['required', Rule::enum(BillKind::class)],
            'amount' => MoneyRules::amount(),
            'currency' => MoneyRules::currency(),
            'repeat' => ['nullable', Rule::enum(RecurrenceFrequency::class)],
            'repeat_interval' => ['exclude_without:repeat', 'required', 'integer', 'between:1,99'],
            'next_due_on' => ['nullable', 'required_with:repeat', 'date_format:Y-m-d'],
            'remind_days_before' => ['nullable', 'integer', 'between:0,60'],
            'autopay' => ['nullable', 'boolean'],
            'payee' => MoneyRules::text(),
            'notes' => MoneyRules::text(5000),
            'cancelled' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function billAttributes(): array
    {
        return [
            'name' => $this->string('name')->trim()->toString(),
            'kind' => BillKind::from($this->string('kind')->toString()),
            'amount' => $this->string('amount')->toString(),
            'currency' => $this->string('currency')->toString(),
            'recurrence_rule' => $this->filled('repeat')
                ? (new RecurrenceRule(RecurrenceFrequency::from($this->string('repeat')->toString()), $this->integer('repeat_interval')))->toString()
                : null,
            'next_due_on' => $this->filled('next_due_on') ? $this->string('next_due_on')->toString() : null,
            'remind_days_before' => $this->filled('remind_days_before') ? $this->integer('remind_days_before') : 3,
            'autopay' => $this->boolean('autopay'),
            'payee' => $this->filled('payee') ? $this->string('payee')->trim()->toString() : null,
            'notes' => $this->input('notes'),
        ];
    }
}
