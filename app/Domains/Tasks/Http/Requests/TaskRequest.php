<?php

namespace App\Domains\Tasks\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use App\Domains\Tasks\Enums\TaskPriority;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class TaskRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'title' => [$required, 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['sometimes', Rule::enum(TaskStatus::class)->only($this->allowedStatuses())],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'due_on' => ['nullable', 'date_format:Y-m-d'],
            'scheduled_on' => ['nullable', 'date_format:Y-m-d'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'assignee_family_member_id' => ['nullable', 'integer', $this->inHousehold('family_members')],
            'event_id' => ['nullable', 'integer', $this->inHousehold('calendar_events')],
            'parent_id' => ['nullable', 'integer', $this->inHousehold('tasks'), $this->validParent(...)],
            'life_area_id' => ['nullable', 'integer', $this->inHousehold('life_areas')],
            'goal_id' => ['nullable', 'integer', $this->inHousehold('goals')],
            'project_id' => ['nullable', 'integer', $this->inHousehold('projects')],
            'tags' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function taskAttributes(): array
    {
        return $this->safe()->except('tags');
    }

    /**
     * @return list<string>
     */
    public function tagNames(): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', $this->string('tags')->toString()))));
    }

    /**
     * A completed task keeps its status until it is reopened.
     *
     * @return list<TaskStatus>
     */
    private function allowedStatuses(): array
    {
        $task = $this->route('task');

        if ($task instanceof Task && $task->status === TaskStatus::Completed) {
            return [TaskStatus::Completed];
        }

        return TaskStatus::selectable();
    }

    /**
     * Subtasks are one level deep.
     */
    private function validParent(string $attribute, mixed $value, Closure $fail): void
    {
        $task = $this->route('task');
        $parent = Task::query()->forHousehold($this->household())->whereKey($value)->first();

        if ($parent === null) {
            return;
        }

        if ($parent->parent_id !== null || ($task instanceof Task && ($task->is($parent) || $task->subtasks()->exists()))) {
            $fail('Subtasks can only be one level deep.');
        }
    }
}
