<?php

namespace App\Domains\Projects\Http\Controllers;

use App\Domains\Goals\Models\Goal;
use App\Domains\Goals\Models\LifeArea;
use App\Domains\Identity\Models\Household;
use App\Domains\Projects\Enums\ProjectStatus;
use App\Domains\Projects\Http\Requests\ProjectRequest;
use App\Domains\Projects\Models\Project;
use App\Domains\Projects\Queries\ProjectProgress;
use App\Domains\Tasks\Models\Task;
use App\Domains\Tasks\Models\TaskCompletion;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request, ProjectProgress $progress): Response
    {
        $household = $this->household($request);
        $showArchived = $request->boolean('archived');
        $projects = Project::query()->forHousehold($household)
            ->when(! $showArchived, fn (Builder $query) => $query->where('status', '!=', ProjectStatus::Archived))
            ->with('lifeArea:id,name,color', 'goal:id,title')
            ->orderByRaw('target_on is null')->orderBy('target_on')->orderBy('title')
            ->get(['id', 'life_area_id', 'goal_id', 'title', 'objective', 'status', 'target_on']);
        $percentages = $progress->handle(array_values($projects->map(fn (Project $project): int => $project->id)->all()));

        return Inertia::render('projects/index', [
            'view' => $request->string('view')->toString() === 'board' ? 'board' : 'list',
            'showArchived' => $showArchived,
            'projects' => $projects->map(fn (Project $project): array => [...$project->toArray(), ...$percentages[$project->id]]),
            'statuses' => array_column(ProjectStatus::cases(), 'value'),
            'boardStatuses' => array_column(ProjectStatus::board(), 'value'),
            'canManage' => $request->user()->can('create', Project::class),
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);

        $project = DB::transaction(function () use ($request): Project {
            $project = new Project($request->validated());
            $project->household()->associate($request->household())->save();
            $this->log($project, $request->user(), $project->status === ProjectStatus::Idea ? 'Added to the parking lot' : 'Project created');

            return $project;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => $project->status === ProjectStatus::Idea ? __('Idea parked.') : __('Project added.')]);

        return $project->status === ProjectStatus::Idea ? back() : to_route('projects.show', $project);
    }

    public function show(Request $request, Project $project, ProjectProgress $progress): Response
    {
        Gate::authorize('view', $project);

        $household = $this->household($request);

        return Inertia::render('projects/show', [
            'project' => [...$project->load('lifeArea:id,name,color', 'goal:id,title')->toArray(), ...$progress->handle([$project->id])[$project->id]],
            'milestones' => $project->milestones()->get(),
            'tasks' => $project->tasks()->whereNull('archived_at')->whereNull('parent_id')
                ->with('assignee:id,name,color')
                ->orderByRaw("status in ('completed', 'cancelled')")->orderByRaw('coalesce(scheduled_on, due_on) is null')->orderByRaw('coalesce(scheduled_on, due_on)')->orderBy('id')
                ->limit(200)
                ->get(['id', 'title', 'status', 'priority', 'due_on', 'scheduled_on', 'assignee_family_member_id', 'project_id']),
            'resources' => $project->resources()->latest()->get(),
            'history' => $this->history($project),
            'statuses' => array_column(ProjectStatus::cases(), 'value'),
            ...$this->formOptions($household, $project),
            'today' => $request->user()->localDate(),
            'canManage' => $request->user()->can('update', $project),
            'canManageTasks' => $request->user()->can('create', Task::class),
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        DB::transaction(function () use ($request, $project): void {
            $before = $project->status;
            $project->fill($request->validated());
            $this->applyStatus($project, $before, $request->user());
            $project->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project saved.')]);

        return back();
    }

    public function status(ProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        DB::transaction(function () use ($request, $project): void {
            $before = $project->status;
            $project->status = ProjectStatus::from($request->string('status')->toString());
            $this->applyStatus($project, $before, $request->user());
            $project->save();
        });

        return back();
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $project->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Project deleted. Its tasks were kept.')]);

        return to_route('projects.index');
    }

    private function applyStatus(Project $project, ProjectStatus $before, User $user): void
    {
        if ($project->status === $before) {
            return;
        }

        $project->forceFill(['completed_at' => $project->status === ProjectStatus::Completed ? now() : null]);
        $this->log($project, $user, __('Status changed from :from to :to', ['from' => str_replace('_', ' ', $before->value), 'to' => str_replace('_', ' ', $project->status->value)]));
    }

    private function log(Project $project, User $user, string $description): void
    {
        $project->activities()->create(['user_id' => $user->id, 'description' => $description]);
    }

    /**
     * Logged changes and task completions together, newest first.
     *
     * @return list<array{key: string, at: string, description: string, user: string|null}>
     */
    private function history(Project $project): array
    {
        $activities = $project->activities()->with('user:id,name')->latest('created_at')->latest('id')->limit(100)->get()
            ->map(fn ($activity): array => ['key' => "activity-{$activity->id}", 'at' => $activity->created_at->toIso8601String(), 'description' => $activity->description, 'user' => $activity->user?->name]);

        $completions = TaskCompletion::query()
            ->whereHas('task', fn (Builder $query) => $query->where('project_id', $project->id))
            ->with('task:id,title')
            ->latest('completed_at')
            ->limit(100)
            ->get()
            ->map(fn (TaskCompletion $completion): array => ['key' => "completion-{$completion->id}", 'at' => $completion->completed_at->toIso8601String(), 'description' => sprintf('Completed task “%s”', $completion->task->title), 'user' => null]);

        return array_values($activities->concat($completions)->sortByDesc('at')->take(100)->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Household $household, Project $project): array
    {
        return [
            'lifeAreas' => LifeArea::query()->forHousehold($household)
                ->where(fn (Builder $query) => $query->whereNull('archived_at')->orWhere('id', $project->life_area_id))
                ->orderBy('position')->orderBy('name')->get(['id', 'name']),
            'goals' => Goal::query()->forHousehold($household)
                ->where(fn (Builder $query) => $query->whereIn('status', ['not_started', 'active', 'on_hold'])->orWhere('id', $project->goal_id))
                ->orderBy('title')->get(['id', 'title']),
        ];
    }
}
