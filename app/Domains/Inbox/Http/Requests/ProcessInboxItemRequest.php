<?php

namespace App\Domains\Inbox\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use App\Domains\Inbox\Enums\InboxResolution;
use App\Domains\Tasks\Enums\TaskPriority;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ProcessInboxItemRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'resolution' => ['required', Rule::enum(InboxResolution::class)],
            'title' => ['exclude_unless:resolution,task', 'required', 'string', 'max:255'],
            'priority' => ['exclude_unless:resolution,task', 'sometimes', Rule::enum(TaskPriority::class)],
            'due_on' => ['exclude_unless:resolution,task', 'nullable', 'date_format:Y-m-d'],
            'scheduled_on' => ['exclude_unless:resolution,task', 'nullable', 'date_format:Y-m-d'],
        ];
    }

    public function resolution(): InboxResolution
    {
        return InboxResolution::from($this->string('resolution')->toString());
    }
}
