<?php

namespace App\Domains\Tasks\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use App\Domains\Tasks\Models\Task;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class TaskDependencyRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'depends_on_task_id' => ['required', 'integer', $this->inHousehold('tasks'), $this->acyclic(...)],
        ];
    }

    /**
     * A task cannot wait on itself, directly or through other tasks.
     */
    private function acyclic(string $attribute, mixed $value, Closure $fail): void
    {
        $task = $this->route('task');

        if (! $task instanceof Task) {
            return;
        }

        $frontier = [(int) $value];
        $seen = [];

        while ($frontier !== []) {
            if (in_array($task->id, $frontier, true)) {
                $fail(__('That would make the tasks wait on each other.'));

                return;
            }

            $seen = [...$seen, ...$frontier];
            $frontier = array_values(array_diff(
                DB::table('task_dependencies')->whereIn('task_id', $frontier)->pluck('depends_on_task_id')->map(intval(...))->all(),
                $seen,
            ));
        }
    }
}
