<?php

namespace App\Domains\Projects\Http\Controllers;

use App\Domains\Projects\Http\Requests\ProjectRecordRequest;
use App\Domains\Projects\Models\Project;
use App\Domains\Projects\Models\ProjectMilestone;
use App\Domains\Projects\Models\ProjectResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Milestones and resources follow their project's permissions. Milestone changes are logged.
 */
class ProjectRecordController extends Controller
{
    public function storeMilestone(ProjectRecordRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        DB::transaction(function () use ($request, $project): void {
            $milestone = $project->milestones()->create([...$request->validated(), 'position' => (int) $project->milestones()->max('position') + 1]);
            $project->activities()->create(['user_id' => $request->user()->id, 'description' => __('Milestone added: :title', ['title' => $milestone->title])]);
        });

        return back();
    }

    public function updateMilestone(ProjectRecordRequest $request, ProjectMilestone $milestone): RedirectResponse
    {
        Gate::authorize('update', $milestone->project);

        $completed = $request->boolean('completed');

        if ($completed !== ($milestone->completed_at !== null)) {
            DB::transaction(function () use ($request, $milestone, $completed): void {
                $milestone->forceFill(['completed_at' => $completed ? now() : null])->save();
                $milestone->project->activities()->create([
                    'user_id' => $request->user()->id,
                    'description' => $completed ? __('Milestone reached: :title', ['title' => $milestone->title]) : __('Milestone reopened: :title', ['title' => $milestone->title]),
                ]);
            });
        }

        return back();
    }

    public function destroyMilestone(ProjectMilestone $milestone): RedirectResponse
    {
        Gate::authorize('update', $milestone->project);

        $milestone->delete();

        return back();
    }

    public function storeResource(ProjectRecordRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $project->resources()->create($request->validated());

        return back();
    }

    public function destroyResource(ProjectResource $resource): RedirectResponse
    {
        Gate::authorize('update', $resource->project);

        $resource->delete();

        return back();
    }
}
