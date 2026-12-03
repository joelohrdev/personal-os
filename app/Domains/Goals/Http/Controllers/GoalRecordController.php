<?php

namespace App\Domains\Goals\Http\Controllers;

use App\Domains\Goals\Actions\RecordGoalUpdate;
use App\Domains\Goals\Http\Requests\GoalRecordRequest;
use App\Domains\Goals\Models\Goal;
use App\Domains\Goals\Models\GoalMilestone;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Progress updates and milestones belong to a goal and follow its permissions.
 */
class GoalRecordController extends Controller
{
    public function storeUpdate(GoalRecordRequest $request, Goal $goal, RecordGoalUpdate $recordGoalUpdate): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $recordGoalUpdate->handle($goal, $request->user(), $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Progress recorded.')]);

        return back();
    }

    public function storeMilestone(GoalRecordRequest $request, Goal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $goal->milestones()->create([...$request->validated(), 'position' => (int) $goal->milestones()->max('position') + 1]);

        return back();
    }

    public function updateMilestone(GoalRecordRequest $request, GoalMilestone $milestone): RedirectResponse
    {
        Gate::authorize('update', $milestone->goal);

        $milestone->forceFill(['completed_at' => $request->boolean('completed') ? $milestone->completed_at ?? now() : null])->save();

        return back();
    }

    public function destroyMilestone(GoalMilestone $milestone): RedirectResponse
    {
        Gate::authorize('update', $milestone->goal);

        $milestone->delete();

        return back();
    }
}
