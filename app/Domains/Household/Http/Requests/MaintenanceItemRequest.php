<?php

namespace App\Domains\Household\Http\Requests;

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\RecurrenceFrequency;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use App\Domains\Tasks\Enums\RecurrenceMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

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
            'repeat' => ['required', Rule::enum(RecurrenceFrequency::class)],
            'repeat_interval' => ['required', 'integer', 'between:1,99'],
            'mode' => ['required', Rule::enum(RecurrenceMode::class)],
            'due_on' => ['required', 'date_format:Y-m-d'],
            'provider' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array{asset_id: int, title: string, recurrence_rule: string, mode: RecurrenceMode, starts_on: string, due_on: string, provider: string|null, notes: string|null}
     */
    public function itemAttributes(): array
    {
        $dueOn = $this->string('due_on')->toString();

        return [
            'asset_id' => $this->integer('asset_id'),
            'title' => $this->string('title')->toString(),
            'recurrence_rule' => (new RecurrenceRule(RecurrenceFrequency::from($this->string('repeat')->toString()), $this->integer('repeat_interval')))->toString(),
            'mode' => RecurrenceMode::from($this->string('mode')->toString()),
            'starts_on' => $dueOn,
            'due_on' => $dueOn,
            'provider' => $this->input('provider'),
            'notes' => $this->input('notes'),
        ];
    }
}
