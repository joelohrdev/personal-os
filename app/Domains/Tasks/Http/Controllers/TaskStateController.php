<?php

namespace App\Domains\Tasks\Http\Controllers;

use App\Domains\Tasks\Actions\CompleteTask;
use App\Domains\Tasks\Actions\ReopenTask;
use App\Domains\Tasks\Models\Task;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskStateController extends Controller
{
    public function complete(Request $request, Task $task, CompleteTask $completeTask): RedirectResponse
    {
        Gate::authorize('update', $task);

        $completeTask->handle($task, $request->user(), $request->string('occurrence')->toString() ?: null);

        return back();
    }

    public function reopen(Task $task, ReopenTask $reopenTask): RedirectResponse
    {
        Gate::authorize('update', $task);

        $reopenTask->handle($task);

        return back();
    }

    public function archive(Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        $task->forceFill(['archived_at' => now()])->save();
        $task->subtasks()->whereNull('archived_at')->update(['archived_at' => now()]);

        return to_route('tasks.index');
    }
}
