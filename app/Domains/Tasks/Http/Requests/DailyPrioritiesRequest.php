<?php

namespace App\Domains\Tasks\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class DailyPrioritiesRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'priorities' => ['present', 'array', 'max:3'],
            'priorities.*.task_id' => ['nullable', 'integer', 'distinct', $this->inHousehold('tasks')],
            'priorities.*.title' => ['nullable', 'required_without:priorities.*.task_id', 'string', 'max:255'],
        ];
    }

    /**
     * @return list<array{task_id?: int|null, title?: string|null}>
     */
    public function items(): array
    {
        return array_values($this->validated('priorities'));
    }

    public function createsTasks(): bool
    {
        return collect($this->items())->contains(fn (array $item): bool => empty($item['task_id']));
    }

    /**
     * Blank slots are ignored.
     */
    protected function prepareForValidation(): void
    {
        $priorities = collect($this->array('priorities'))
            ->filter(fn (mixed $item): bool => is_array($item) && (filled($item['task_id'] ?? null) || filled($item['title'] ?? null)))
            ->map(fn (array $item): array => filled($item['task_id'] ?? null) ? ['task_id' => $item['task_id']] : ['title' => $item['title']])
            ->values()
            ->all();

        $this->merge(['priorities' => $priorities]);
    }
}
