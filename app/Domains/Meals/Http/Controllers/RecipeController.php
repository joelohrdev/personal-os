<?php

namespace App\Domains\Meals\Http\Controllers;

use App\Domains\Meals\Actions\AddItemsToList;
use App\Domains\Meals\Http\Requests\RecipeRequest;
use App\Domains\Meals\Models\Recipe;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RecipeController extends Controller
{
    public function index(Request $request): Response
    {
        $request->validate(['search' => ['nullable', 'string', 'max:200']]);
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('recipes/index', [
            'search' => $search,
            'recipes' => Recipe::query()->forHousehold($this->household($request))
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('title', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->orWhere('ingredients', 'like', '%'.addcslashes($search, '%_\\').'%')))
                ->orderBy('title')
                ->get(['id', 'title', 'servings', 'prep_minutes']),
            'canManage' => $request->user()->can('create', Recipe::class),
        ]);
    }

    public function store(RecipeRequest $request): RedirectResponse
    {
        $recipe = new Recipe($request->validated());
        $recipe->household_id = $request->household()->id;
        $recipe->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Recipe saved.')]);

        return to_route('recipes.show', $recipe);
    }

    public function show(Request $request, Recipe $recipe): Response
    {
        Gate::authorize('view', $recipe);

        return Inertia::render('recipes/show', [
            'recipe' => [...$recipe->toArray(), 'ingredient_lines' => $recipe->ingredientLines()],
            'lists' => ShoppingListController::openLists($this->household($request)),
            'canManage' => $request->user()->can('update', $recipe),
        ]);
    }

    public function update(RecipeRequest $request, Recipe $recipe): RedirectResponse
    {
        $recipe->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return back();
    }

    public function destroy(Recipe $recipe): RedirectResponse
    {
        Gate::authorize('delete', $recipe);

        $recipe->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Recipe deleted. Planned meals keep their name.')]);

        return to_route('recipes.index');
    }

    /**
     * Put the recipe's ingredients on a shopping list.
     */
    public function shop(Request $request, Recipe $recipe, AddItemsToList $addItems): RedirectResponse
    {
        Gate::authorize('view', $recipe);
        $list = ShoppingListController::chosenList($request, $this->household($request));

        $added = $addItems->handle($list, $request->user(), $recipe->ingredientLines(), $recipe->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice(':count item added to :list.|:count items added to :list.', $added, ['list' => $list->name])]);

        return back();
    }
}
