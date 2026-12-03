<?php

namespace App\Domains\Tasks\Http\Controllers;

use App\Domains\Tasks\Actions\CarryOverPriorities;
use App\Domains\Tasks\Actions\SetDailyPriorities;
use App\Domains\Tasks\Http\Requests\DailyPrioritiesRequest;
use App\Domains\Tasks\Models\Task;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class DailyPriorityController extends Controller
{
    public function update(DailyPrioritiesRequest $request, string $date, SetDailyPriorities $setDailyPriorities): RedirectResponse
    {
        if ($request->createsTasks()) {
            Gate::authorize('create', Task::class);
        }

        $setDailyPriorities->handle($request->user(), $request->household(), $this->calendarDate($date), $request->items());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Priorities saved.')]);

        return back();
    }

    public function carryOver(Request $request, string $date, CarryOverPriorities $carryOverPriorities): RedirectResponse
    {
        Gate::authorize('create', Task::class);

        $validated = $request->validate([
            'task_ids' => ['required', 'array', 'max:3'],
            'task_ids.*' => ['integer'],
        ]);

        $moved = $carryOverPriorities->handle($request->user(), $this->calendarDate($date), array_values(array_map(intval(...), $validated['task_ids'])));

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{0} Nothing to move.|{1} Moved 1 task to tomorrow.|[2,*] Moved :count tasks to tomorrow.', $moved)]);

        return back();
    }
}
