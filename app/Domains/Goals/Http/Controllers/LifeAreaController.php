<?php

namespace App\Domains\Goals\Http\Controllers;

use App\Domains\Goals\Actions\EnsureDefaultLifeAreas;
use App\Domains\Goals\Http\Requests\GoalRecordRequest;
use App\Domains\Goals\Models\LifeArea;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LifeAreaController extends Controller
{
    public function index(Request $request, EnsureDefaultLifeAreas $ensureDefaultLifeAreas): Response
    {
        $household = $this->household($request);
        $ensureDefaultLifeAreas->handle($household);

        return Inertia::render('goals/life-areas', [
            'areas' => LifeArea::query()->forHousehold($household)
                ->withCount(['goals', 'goals as open_goals_count' => fn ($query) => $query->whereIn('status', ['not_started', 'active', 'on_hold'])])
                ->orderByRaw('archived_at is not null')->orderBy('position')->orderBy('name')
                ->get(),
            'canManage' => $request->user()->can('create', LifeArea::class),
        ]);
    }

    public function store(GoalRecordRequest $request): RedirectResponse
    {
        Gate::authorize('create', LifeArea::class);

        $household = $this->household($request);
        $area = new LifeArea([...$request->safe()->only('name', 'color'), 'position' => (int) LifeArea::query()->forHousehold($household)->max('position') + 1]);
        $area->household()->associate($household)->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Life area added.')]);

        return back();
    }

    public function update(GoalRecordRequest $request, LifeArea $lifeArea): RedirectResponse
    {
        Gate::authorize('update', $lifeArea);

        $lifeArea->fill($request->safe()->only('name', 'color'));

        if ($request->has('archived')) {
            $lifeArea->forceFill(['archived_at' => $request->boolean('archived') ? $lifeArea->archived_at ?? now() : null]);
        }

        $lifeArea->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => $lifeArea->archived_at ? __('Life area archived. Its goals and tasks are kept.') : __('Life area saved.')]);

        return back();
    }
}
