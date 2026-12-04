<?php

namespace App\Domains\Habits\Http\Controllers;

use App\Domains\Goals\Models\Goal;
use App\Domains\Goals\Models\LifeArea;
use App\Domains\Habits\Enums\HabitSchedule;
use App\Domains\Habits\Http\Requests\HabitRequest;
use App\Domains\Habits\Models\Habit;
use App\Domains\Habits\Queries\HabitStats;
use App\Domains\Identity\Models\Household;
use App\Domains\Reading\Actions\SyncReadingHabits;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HabitController extends Controller
{
    public function index(Request $request, HabitStats $stats): Response
    {
        $user = $request->user();
        $showArchived = $request->boolean('archived');
        $habits = Habit::query()->whereBelongsTo($user)
            ->when(! $showArchived, fn (Builder $query) => $query->whereNull('archived_at'))
            ->with('lifeArea:id,name,color')
            ->orderByRaw('archived_at is not null')->orderBy('name')
            ->get();
        $numbers = $stats->handle($habits, $user->localDate());

        return Inertia::render('habits/index', [
            'today' => $user->localDate(),
            'showArchived' => $showArchived,
            'habits' => $habits->map(fn (Habit $habit): array => [...$habit->toArray(), 'stats' => $numbers[$habit->id]]),
            ...$this->formOptions($this->household($request)),
        ]);
    }

    public function store(HabitRequest $request, SyncReadingHabits $syncReadingHabits): RedirectResponse
    {
        Gate::authorize('create', Habit::class);

        $habit = new Habit($request->habitAttributes());
        $habit->household()->associate($request->household());
        $habit->user()->associate($request->user())->save();
        $syncReadingHabits->backfill($habit);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Habit added.')]);

        return back();
    }

    public function show(Request $request, Habit $habit, HabitStats $stats): Response
    {
        Gate::authorize('view', $habit);

        $today = $request->user()->localDate();

        return Inertia::render('habits/show', [
            'today' => $today,
            'habit' => [...$habit->load('lifeArea:id,name,color', 'goal:id,title')->toArray(), 'stats' => $stats->handle(collect([$habit]), $today, 84)[$habit->id]],
            'logs' => $habit->logs()->latest('local_date')->limit(60)->get(['id', 'local_date', 'value', 'notes']),
            ...$this->formOptions($this->household($request), $habit),
        ]);
    }

    public function update(HabitRequest $request, Habit $habit, SyncReadingHabits $syncReadingHabits): RedirectResponse
    {
        Gate::authorize('update', $habit);

        $habit->update($request->habitAttributes());
        $syncReadingHabits->backfill($habit);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Habit saved.')]);

        return back();
    }

    public function archive(Request $request, Habit $habit): RedirectResponse
    {
        Gate::authorize('update', $habit);

        $habit->forceFill(['archived_at' => $habit->archived_at === null ? now() : null])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => $habit->archived_at ? __('Habit archived. Its history is kept.') : __('Habit restored.')]);

        return back();
    }

    public function destroy(Habit $habit): RedirectResponse
    {
        Gate::authorize('delete', $habit);

        $habit->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Habit and its history deleted.')]);

        return to_route('habits.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Household $household, ?Habit $habit = null): array
    {
        return [
            'schedules' => array_column(HabitSchedule::cases(), 'value'),
            'lifeAreas' => LifeArea::query()->forHousehold($household)
                ->where(fn (Builder $query) => $query->whereNull('archived_at')->orWhere('id', $habit?->life_area_id))
                ->orderBy('position')->orderBy('name')->get(['id', 'name']),
            'goals' => Goal::query()->forHousehold($household)
                ->where(fn (Builder $query) => $query->whereIn('status', ['not_started', 'active', 'on_hold'])->orWhere('id', $habit?->goal_id))
                ->orderBy('title')->get(['id', 'title']),
        ];
    }
}
