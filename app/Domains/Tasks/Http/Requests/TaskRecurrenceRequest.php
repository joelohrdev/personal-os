<?php

namespace App\Domains\Tasks\Http\Requests;

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\RecurrenceFrequency;
use App\Domains\Tasks\Enums\RecurrenceMode;
use App\Domains\Tasks\Models\Task;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TaskRecurrenceRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'repeat' => ['nullable', Rule::enum(RecurrenceFrequency::class)],
            'mode' => ['exclude_without:repeat', 'required', Rule::enum(RecurrenceMode::class)],
            'repeat_interval' => ['exclude_without:repeat', 'nullable', 'integer', 'between:1,99'],
            'repeat_weekdays' => ['exclude_unless:repeat,WEEKLY', 'nullable', 'array'],
            'repeat_weekdays.*' => ['integer', 'between:1,7'],
            'repeat_until' => ['exclude_without:repeat', 'nullable', 'date_format:Y-m-d'],
            'repeat_count' => ['exclude_without:repeat', 'nullable', 'integer', 'between:1,999'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $task = $this->route('task');

            if ($this->filled('repeat') && $task instanceof Task && $task->due_on === null) {
                $validator->errors()->add('repeat', __('Set a due date first. The series starts from it.'));
            }
        }];
    }

    public function rule(): ?RecurrenceRule
    {
        if (! $this->filled('repeat')) {
            return null;
        }

        $frequency = RecurrenceFrequency::from($this->string('repeat')->toString());

        return new RecurrenceRule(
            frequency: $frequency,
            interval: max(1, $this->integer('repeat_interval', 1)),
            weekdays: $frequency === RecurrenceFrequency::Weekly ? array_values(array_unique(array_map(intval(...), $this->array('repeat_weekdays')))) : [],
            until: $this->filled('repeat_until') ? $this->string('repeat_until')->toString() : null,
            count: $this->filled('repeat_count') ? $this->integer('repeat_count') : null,
        );
    }

    public function mode(): RecurrenceMode
    {
        return RecurrenceMode::from($this->string('mode')->toString());
    }
}
