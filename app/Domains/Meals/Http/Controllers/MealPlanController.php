<?php

namespace App\Domains\Meals\Http\Controllers;

use App\Domains\Meals\Actions\AddItemsToList;
use App\Domains\Meals\Enums\MealSlot;
use App\Domains\Meals\Http\Requests\MealPlanEntryRequest;
use App\Domains\Meals\Models\MealPlanEntry;
use App\Domains\Meals\Models\Recipe;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MealPlanController extends Controller
{
    public function index(Request $request): Response
    {
        $household = $this->household($request);
        $today = $request->user()->localDate();
        $start = $this->weekStart($request->query('week'), $today);
        $end = CarbonImmutable::parse($start)->addDays(6)->toDateString();

        return Inertia::render('meals/index', [
            'today' => $today,
            'week' => [
                'start' => $start,
                'end' => $end,
                'previous' => CarbonImmutable::parse($start)->subWeek()->toDateString(),
                'next' => CarbonImmutable::parse($start)->addWeek()->toDateString(),
            ],
            'entries' => MealPlanEntry::query()->forHousehold($household)
                ->whereBetween('planned_on', [$start, $end])
                ->orderBy('planned_on')->orderByRaw("field(slot, 'breakfast', 'lunch', 'dinner', 'snack')")->orderBy('id')
                ->get(['id', 'planned_on', 'slot', 'recipe_id', 'title', 'notes']),
            'recipes' => Recipe::query()->forHousehold($household)->orderBy('title')->get(['id', 'title']),
            'lists' => ShoppingListController::openLists($household),
            'slots' => array_column(MealSlot::cases(), 'value'),
            'canManage' => $request->user()->can('create', MealPlanEntry::class),
        ]);
    }

    public function store(MealPlanEntryRequest $request): RedirectResponse
    {
        $entry = new MealPlanEntry($request->entryAttributes());
        $entry->household_id = $request->household()->id;
        $entry->save();

        return back();
    }

    public function destroy(MealPlanEntry $meal): RedirectResponse
    {
        Gate::authorize('delete', $meal);

        $meal->delete();

        return back();
    }

    /**
     * Put the ingredients of every recipe planned in a week on a shopping list.
     */
    public function shop(Request $request, AddItemsToList $addItems): RedirectResponse
    {
        $household = $this->household($request);
        $start = $this->weekStart($request->input('week'), $request->user()->localDate());
        $list = ShoppingListController::chosenList($request, $household);

        $recipes = Recipe::query()->forHousehold($household)
            ->whereIn('id', MealPlanEntry::query()->forHousehold($household)
                ->whereBetween('planned_on', [$start, CarbonImmutable::parse($start)->addDays(6)->toDateString()])
                ->whereNotNull('recipe_id')
                ->select('recipe_id'))
            ->get();

        $added = $recipes->sum(fn (Recipe $recipe): int => $addItems->handle($list, $request->user(), $recipe->ingredientLines(), $recipe->id));

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice(':count item added to :list.|:count items added to :list.', $added, ['list' => $list->name])]);

        return back();
    }

    /**
     * The Monday of the week containing the given date, or of this week.
     */
    private function weekStart(mixed $week, string $today): string
    {
        $date = is_string($week) && $week !== '' ? $this->calendarDate($week) : $today;

        return CarbonImmutable::parse($date)->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
    }
}
