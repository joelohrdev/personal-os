<?php

namespace App\Domains\Goals\Http\Controllers;

use App\Domains\Goals\Actions\EnsureDefaultLifeAreas;
use App\Domains\Goals\Enums\GoalLevel;
use App\Domains\Goals\Enums\GoalStatus;
use App\Domains\Goals\Enums\ProgressMode;
use App\Domains\Goals\Http\Requests\GoalRequest;
use App\Domains\Goals\Models\Goal;
use App\Domains\Goals\Models\LifeArea;
use App\Domains\Goals\Queries\GoalProgress;
use App\Domains\Habits\Models\Habit;
use App\Domains\Identity\Models\Household;
use App\Domains\Projects\Models\Project;
use App\Domains\Tasks\Models\Task;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GoalController extends Controller
{
    private const array LIST_COLUMNS = ['id', 'life_area_id', 'parent_id', 'level', 'title', 'status', 'progress_mode', 'due_on', 'current_value', 'target_value', 'unit'];

    public function index(Request $request, GoalProgress $progress, EnsureDefaultLifeAreas $ensureDefaultLifeAreas): Response
    {
        $household = $this->household($request);
        $ensureDefaultLifeAreas->handle($household);
        $area = $request->integer('area') ?: null;
        $showClosed = $request->boolean('closed');
        $percentages = $progress->handle($household);

        $goals = Goal::query()->forHousehold($household)
            ->when($area, fn ($query) => $query->where('life_area_id', $area))
            ->when(! $showClosed, fn ($query) => $query->whereIn('status', array_filter(GoalStatus::cases(), fn (GoalStatus $status): bool => $status->isOpen())))
            ->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('title')
            ->get(self::LIST_COLUMNS)
            ->map(fn (Goal $goal): array => [...$goal->toArray(), 'percent' => $percentages[$goal->id] ?? null]);

        return Inertia::render('goals/index', [
            'goals' => $goals,
            'filters' => ['area' => $area, 'closed' => $showClosed],
            ...$this->formOptions($household),
            'canManage' => $request->user()->can('create', Goal::class),
        ]);
    }

    public function store(GoalRequest $request): RedirectResponse
    {
        Gate::authorize('create', Goal::class);

        $goal = new Goal($request->validated());
        $goal->household()->associate($request->household())->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Goal added.')]);

        return to_route('goals.show', $goal);
    }

    public function show(Request $request, Goal $goal, GoalProgress $progress): Response
    {
        Gate::authorize('view', $goal);

        $household = $this->household($request);
        $percentages = $progress->handle($household);

        return Inertia::render('goals/show', [
            'goal' => [...$goal->load('lifeArea:id,name,color', 'parent:id,title,level')->toArray(), 'percent' => $percentages[$goal->id] ?? null],
            'children' => $goal->children()->orderBy('title')->get(self::LIST_COLUMNS)
                ->map(fn (Goal $child): array => [...$child->toArray(), 'percent' => $percentages[$child->id] ?? null]),
            'milestones' => $goal->milestones()->get(),
            'habits' => Habit::query()->whereBelongsTo($request->user())->where('goal_id', $goal->id)->orderBy('name')->get(['id', 'name', 'archived_at']),
            'projects' => Project::query()->forHousehold($household)->where('goal_id', $goal->id)->orderBy('title')->get(['id', 'title', 'status']),
            'updates' => $goal->updates()->with('user:id,name')->latest('recorded_at')->latest('id')->limit(100)->get(),
            'tasks' => $goal->tasks()->whereNull('archived_at')->orderByRaw('status = ?', ['completed'])->orderBy('due_on')->limit(100)
                ->get(['id', 'title', 'status', 'priority', 'due_on', 'scheduled_on', 'goal_id']),
            'modes' => collect(ProgressMode::cases())->map(fn (ProgressMode $mode): array => ['value' => $mode->value, 'description' => $mode->description()]),
            ...$this->formOptions($household, $goal),
            'canManage' => $request->user()->can('update', $goal),
            'canManageTasks' => $request->user()->can('create', Task::class),
        ]);
    }

    public function update(GoalRequest $request, Goal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $goal->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Goal saved.')]);

        return back();
    }

    public function destroy(Goal $goal): RedirectResponse
    {
        Gate::authorize('delete', $goal);

        $goal->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Goal deleted. Goals and tasks under it were kept.')]);

        return to_route('goals.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Household $household, ?Goal $goal = null): array
    {
        return [
            'levels' => collect(GoalLevel::cases())->map(fn (GoalLevel $level): array => ['value' => $level->value, 'label' => $level->label(), 'parent' => $level->parentLevel()?->value]),
            'statuses' => array_column(GoalStatus::cases(), 'value'),
            'progressModes' => array_column(ProgressMode::cases(), 'value'),
            'lifeAreas' => LifeArea::query()->forHousehold($household)
                ->where(fn ($query) => $query->active()->orWhere('id', $goal?->life_area_id))
                ->orderBy('position')->orderBy('name')
                ->get(['id', 'name', 'color']),
            'parentChoices' => Goal::query()->forHousehold($household)
                ->whereIn('level', [GoalLevel::Vision, GoalLevel::Annual])
                ->when($goal, fn ($query) => $query->whereKeyNot($goal->id))
                ->orderBy('title')
                ->get(['id', 'title', 'level']),
        ];
    }
}
