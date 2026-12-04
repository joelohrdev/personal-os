<?php

namespace App\Domains\Chores\Http\Controllers;

use App\Domains\Chores\Actions\GenerateChorePlan;
use App\Domains\Chores\Enums\PlanSource;
use App\Domains\Chores\Models\ChorePlan;
use App\Domains\Chores\Models\ChorePlanItem;
use App\Domains\Chores\Models\Room;
use App\Domains\Intelligence\Enums\AiCategory;
use App\Domains\Intelligence\Exceptions\AiUnavailable;
use App\Domains\Intelligence\Support\AiSettings;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Rooms to keep clean and the week's cleaning plan. Owners and adults manage rooms and make
 * plans; every member can tick off what they cleaned.
 */
class ChoreController extends Controller
{
    public function index(Request $request, AiSettings $aiSettings): Response
    {
        $user = $request->user();
        $household = $this->household($request);
        $today = $user->localDate();
        $weekStart = $this->weekStart($request->date('week')?->toDateString() ?? $today);
        $plan = ChorePlan::query()->forHousehold($household)->where('week_start', $weekStart->toDateString())->first();

        return Inertia::render('chores/index', [
            'week' => $weekStart->toDateString(),
            'today' => $today,
            'days' => array_map(fn (int $offset): string => $weekStart->addDays($offset)->toDateString(), range(0, 6)),
            'previousWeek' => $weekStart->subWeek()->toDateString(),
            'nextWeek' => $weekStart->addWeek()->toDateString(),
            'rooms' => Room::query()->forHousehold($household)->orderBy('name')->get(['id', 'name', 'tasks', 'times_per_week', 'minutes']),
            'plan' => $plan === null ? null : [
                'source' => $plan->source->value,
                'summary' => $plan->summary,
                'items' => $plan->items()->orderBy('day')->orderBy('room_name')->get()
                    ->map(fn (ChorePlanItem $item): array => [
                        'id' => $item->id,
                        'room_name' => $item->room_name,
                        'day' => $item->day->toDateString(),
                        'task' => $item->task,
                        'done' => $item->done_at !== null,
                    ]),
            ],
            'canManage' => $user->can('create', Room::class),
            'aiEnabled' => $aiSettings->enabledFor($user),
            'aiSharesChores' => $aiSettings->shares($user, AiCategory::Chores),
        ]);
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        Gate::authorize('create', Room::class);

        $room = new Room($request->validate($this->roomRules()));
        $room->forceFill(['household_id' => $this->household($request)->id])->save();

        return back();
    }

    public function updateRoom(Request $request, Room $room): RedirectResponse
    {
        Gate::authorize('update', $room);

        $room->update(['tasks' => null, 'minutes' => null, ...$request->validate($this->roomRules())]);

        return back();
    }

    public function destroyRoom(Room $room): RedirectResponse
    {
        Gate::authorize('delete', $room);

        $room->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name removed. Past plans keep it.', ['name' => $room->name])]);

        return back();
    }

    public function plan(Request $request, GenerateChorePlan $generate): RedirectResponse
    {
        Gate::authorize('create', Room::class);
        $validated = $request->validate([
            'week' => ['required', 'date_format:Y-m-d'],
            'source' => ['required', Rule::enum(PlanSource::class)],
        ]);
        $household = $this->household($request);
        $weekStart = $this->weekStart($validated['week']);

        if (! Room::query()->forHousehold($household)->exists()) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('Add a room first.')]);

            return back();
        }

        try {
            $generate->handle($household, $request->user(), $weekStart, PlanSource::from($validated['source']));
        } catch (AiUnavailable) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('The AI could not plan this week. Try again, or spread the rooms evenly.')]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Week planned.')]);

        return to_route('chores.index', ['week' => $weekStart->toDateString()]);
    }

    public function toggleItem(Request $request, ChorePlanItem $item): RedirectResponse
    {
        Gate::authorize('view', $item->plan);
        $request->validate(['done' => ['required', 'boolean']]);

        $item->forceFill($request->boolean('done')
            ? ['done_at' => $item->done_at ?? now(), 'done_by' => $item->done_by ?? $request->user()->id]
            : ['done_at' => null, 'done_by' => null])->save();

        return back();
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function roomRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'tasks' => ['nullable', 'string', 'max:500'],
            'times_per_week' => ['required', 'integer', 'between:1,7'],
            'minutes' => ['nullable', 'integer', 'between:5,240'],
        ];
    }

    private function weekStart(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date)->startOfWeek(CarbonImmutable::MONDAY);
    }
}
