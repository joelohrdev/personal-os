<?php

namespace App\Domains\Inbox\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use App\Domains\Tasks\Enums\TaskPriority;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class SplitInboxItemRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tasks' => ['required', 'array', 'min:1', 'max:8'],
            'tasks.*.title' => ['required', 'string', 'max:255'],
            'tasks.*.due_on' => ['nullable', 'date_format:Y-m-d'],
            'tasks.*.priority' => ['sometimes', Rule::enum(TaskPriority::class)],
        ];
    }

    /**
     * @return list<array{title: string, due_on?: string|null, priority?: string}>
     */
    public function tasks(): array
    {
        /** @var list<array{title: string, due_on?: string|null, priority?: string}> $tasks */
        $tasks = array_values($this->validated('tasks'));

        return $tasks;
    }
}
