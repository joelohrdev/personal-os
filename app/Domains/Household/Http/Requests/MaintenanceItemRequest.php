<?php

namespace App\Domains\Household\Http\Requests;

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\RecurrenceFrequency;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use App\Domains\Tasks\Enums\RecurrenceMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * A maintenance schedule needs a date rule, a mileage interval, or both (whichever comes first).
 */
class MaintenanceItemRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'integer', $this->inHousehold('assets')],
            'title' => ['required', 'string', 'max:255'],
            'repeat' => ['nullable', 'required_without:mileage_interval', Rule::enum(RecurrenceFrequency::class)],
            'repeat_interval' => ['exclude_without:repeat', 'required', 'integer', 'between:1,99'],
            'mode' => ['required', Rule::enum(RecurrenceMode::class)],
            'due_on' => ['exclude_without:repeat', 'required', 'date_format:Y-m-d'],
            'mileage_interval' => ['nullable', 'integer', 'between:1,1000000'],
            'due_mileage' => ['exclude_without:mileage_interval', 'required', 'integer', 'between:0,10000000'],
            'provider' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function itemAttributes(): array
    {
        $hasDate = $this->filled('repeat');
        $hasMileage = $this->filled('mileage_interval');
        $dueOn = $hasDate ? $this->string('due_on')->toString() : null;

        return [
            'asset_id' => $this->integer('asset_id'),
            'title' => $this->string('title')->toString(),
            'recurrence_rule' => $hasDate
                ? (new RecurrenceRule(RecurrenceFrequency::from($this->string('repeat')->toString()), $this->integer('repeat_interval')))->toString()
                : null,
            'mode' => RecurrenceMode::from($this->string('mode')->toString()),
            'starts_on' => $dueOn,
            'due_on' => $dueOn,
            'mileage_interval' => $hasMileage ? $this->integer('mileage_interval') : null,
            'due_mileage' => $hasMileage ? $this->integer('due_mileage') : null,
            'provider' => $this->input('provider'),
            'notes' => $this->input('notes'),
        ];
    }
}
