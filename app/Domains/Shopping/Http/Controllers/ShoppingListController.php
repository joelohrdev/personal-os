<?php

namespace App\Domains\Shopping\Http\Controllers;

use App\Domains\Identity\Models\Household;
use App\Domains\Shopping\Actions\AddItemsToList;
use App\Domains\Shopping\Enums\ShoppingCategory;
use App\Domains\Shopping\Http\Requests\ShoppingItemRequest;
use App\Domains\Shopping\Models\ShoppingCategoryChoice;
use App\Domains\Shopping\Models\ShoppingList;
use App\Domains\Shopping\Models\ShoppingListItem;
use App\Domains\Shopping\Support\ShoppingCategorizer;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ShoppingListController extends Controller
{
    public function index(Request $request): Response
    {
        $household = $this->household($request);
        ShoppingList::defaultFor($household);
        $showArchived = $request->boolean('archived');

        return Inertia::render('shopping/index', [
            'showArchived' => $showArchived,
            'lists' => ShoppingList::query()->forHousehold($household)
                ->when(! $showArchived, fn (Builder $query) => $query->whereNull('archived_at'))
                ->withCount(['items as open_count' => fn (Builder $query) => $query->whereNull('checked_at')])
                ->orderByRaw('archived_at is not null')->oldest('id')
                ->get(['id', 'name', 'archived_at']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ShoppingList::class);
        $validated = $request->validate(['name' => ['required', 'string', 'max:255']]);

        $list = ShoppingList::query()->forceCreate(['household_id' => $this->household($request)->id, 'name' => $validated['name']]);

        return to_route('shopping.show', $list);
    }

    public function show(Request $request, ShoppingList $shoppingList): Response
    {
        Gate::authorize('view', $shoppingList);

        return Inertia::render('shopping/show', [
            'list' => $shoppingList->only('id', 'name', 'archived_at'),
            'lists' => ShoppingList::query()->forHousehold($this->household($request))
                ->where(fn (Builder $query) => $query->whereNull('archived_at')->orWhereKey($shoppingList->id))
                ->withCount(['items as open_count' => fn (Builder $query) => $query->whereNull('checked_at')])
                ->oldest('id')
                ->get(['id', 'name']),
            'items' => $shoppingList->items()
                ->orderByRaw('checked_at is not null')->latest('checked_at')->oldest('id')
                ->get(['id', 'name', 'quantity', 'category', 'checked_at']),
            'categories' => ShoppingCategory::options(),
            'canDelete' => $request->user()->can('delete', $shoppingList),
        ]);
    }

    public function update(Request $request, ShoppingList $shoppingList): RedirectResponse
    {
        Gate::authorize('update', $shoppingList);
        $validated = $request->validate(['name' => ['required', 'string', 'max:255'], 'archived' => ['nullable', 'boolean']]);

        $shoppingList->forceFill([
            'name' => $validated['name'],
            'archived_at' => $request->boolean('archived') ? ($shoppingList->archived_at ?? now()) : null,
        ])->save();

        return back();
    }

    public function destroy(ShoppingList $shoppingList): RedirectResponse
    {
        Gate::authorize('delete', $shoppingList);

        $shoppingList->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('List deleted.')]);

        return to_route('shopping.index');
    }

    public function storeItem(ShoppingItemRequest $request, ShoppingList $shoppingList, AddItemsToList $addItems): RedirectResponse
    {
        $name = $request->string('name')->trim()->toString();

        if ($addItems->handle($shoppingList, $request->user(), [$name]) === 0) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __(':name is already on the list.', ['name' => $name])]);
        } elseif ($request->filled('quantity')) {
            $shoppingList->items()->latest('id')->firstOrFail()->update(['quantity' => $request->input('quantity')]);
        }

        return back();
    }

    public function updateItem(Request $request, ShoppingListItem $item): RedirectResponse
    {
        Gate::authorize('update', $item->list);
        $request->validate(['checked' => ['required', 'boolean']]);

        $item->forceFill(['checked_at' => $request->boolean('checked') ? ($item->checked_at ?? now()) : null])->save();

        return back();
    }

    /**
     * Move an item to another store section. The household's choice is remembered, so the
     * same item lands there next time.
     */
    public function moveItem(Request $request, ShoppingListItem $item): RedirectResponse
    {
        Gate::authorize('update', $item->list);
        $validated = $request->validate(['category' => ['required', Rule::enum(ShoppingCategory::class)]]);
        $category = ShoppingCategory::from($validated['category']);

        $item->update(['category' => $category]);

        $key = ShoppingCategorizer::key($item->name);
        $choice = ShoppingCategoryChoice::query()->where('household_id', $item->list->household_id)->where('item_key', $key)->first()
            ?? new ShoppingCategoryChoice;
        $choice->forceFill(['household_id' => $item->list->household_id, 'item_key' => $key, 'category' => $category])->save();

        return back();
    }

    public function destroyItem(ShoppingListItem $item): RedirectResponse
    {
        Gate::authorize('update', $item->list);

        $item->delete();

        return back();
    }

    public function clearChecked(ShoppingList $shoppingList): RedirectResponse
    {
        Gate::authorize('update', $shoppingList);

        $shoppingList->items()->whereNotNull('checked_at')->delete();

        return back();
    }

    /**
     * Open lists to pick from when adding ingredients.
     *
     * @return Collection<int, ShoppingList>
     */
    public static function openLists(Household $household): Collection
    {
        ShoppingList::defaultFor($household);

        return ShoppingList::query()->forHousehold($household)->whereNull('archived_at')->oldest('id')->get(['id', 'name']);
    }

    /**
     * The open list named in the request, or the household's default list.
     */
    public static function chosenList(Request $request, Household $household): ShoppingList
    {
        $request->validate([
            'shopping_list_id' => ['nullable', 'integer', Rule::exists('shopping_lists', 'id')->where('household_id', $household->id)->whereNull('archived_at')],
        ]);
        $list = $request->filled('shopping_list_id')
            ? ShoppingList::query()->whereKey($request->integer('shopping_list_id'))->firstOrFail()
            : ShoppingList::defaultFor($household);
        Gate::authorize('update', $list);

        return $list;
    }
}
