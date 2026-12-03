<?php

namespace App\Domains\Tasks\Http\Controllers;

use App\Domains\Tasks\Http\Requests\TaskDependencyRequest;
use App\Domains\Tasks\Http\Requests\TaskRecurrenceRequest;
use App\Domains\Tasks\Models\Task;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Repetition and dependencies of a task.
 */
class TaskPlanningController extends Controller
{
    public function recurrence(TaskRecurrenceRequest $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        $rule = $request->rule();

        if ($rule === null) {
            $task->recurrence()->delete();
        } else {
            $task->recurrence()->updateOrCreate([], [
                'recurrence_rule' => $rule->toString(),
                'mode' => $request->mode(),
                'timezone' => $request->user()->displayTimezone(),
                'starts_on' => $task->due_on?->toDateString(),
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $rule === null ? __('Task no longer repeats.') : __('Repeat saved.')]);

        return back();
    }

    public function addDependency(TaskDependencyRequest $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        $task->dependencies()->syncWithoutDetaching([$request->integer('depends_on_task_id')]);

        return back();
    }

    public function removeDependency(Task $task, Task $dependency): RedirectResponse
    {
        Gate::authorize('update', $task);

        $task->dependencies()->detach($dependency->id);

        return back();
    }
}
