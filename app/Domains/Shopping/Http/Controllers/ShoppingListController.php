<?php

namespace App\Domains\Shopping\Http\Controllers;

use App\Domains\Identity\Models\Household;
use App\Domains\Shopping\Actions\AddItemsToList;
use App\Domains\Shopping\Enums\ShoppingCategory;
use App\Domains\Shopping\Http\Requests\ShoppingItemRequest;
use App\Domains\Shopping\Models\ShoppingCategoryChoice;
use App\Domains\Shopping\Models\ShoppingList;
use App\Domains\Shopping\Models\ShoppingListItem;
use App\Domains\Shopping\Models\ShoppingListSection;
use App\Domains\Shopping\Support\ShoppingCategorizer;
use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                ->orderByRaw('checked_at is not null')->latest('checked_at')->orderBy('position')->oldest('id')
                ->get(['id', 'name', 'quantity', 'category', 'section_id', 'checked_at'])
                ->map(fn (ShoppingListItem $item): array => [...$item->only('id', 'name', 'quantity', 'checked_at'), 'category' => $item->sectionKey()]),
            'categories' => [
                ...$shoppingList->sections()->oldest('id')->get()
                    ->map(fn (ShoppingListSection $section): array => ['value' => $section->key(), 'label' => $section->name, 'id' => $section->id]),
                ...ShoppingCategory::options(),
            ],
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
     * Change an item's name or quantity. It stays in its section.
     */
    public function editItem(Request $request, ShoppingListItem $item): RedirectResponse
    {
        Gate::authorize('update', $item->list);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'quantity' => ['nullable', 'string', 'max:64'],
        ]);

        $item->update(['name' => $validated['name'], 'quantity' => $validated['quantity'] ?? null]);

        return back();
    }

    /**
     * Move an item to another section. Moving to a built-in section is remembered for the
     * household, so the same item lands there next time; a list's own sections are not.
     */
    public function moveItem(Request $request, ShoppingListItem $item): RedirectResponse
    {
        Gate::authorize('update', $item->list);
        $validated = $request->validate(['category' => ['required', 'string', $this->sectionOn($item->list)]]);

        $this->placeItem($item, $validated['category'], (int) $item->list->items()->max('position') + 1);

        return back();
    }

    /**
     * Set the order of a section's items after one is dragged, including an item dragged in
     * from another section, which is then moved there.
     */
    public function orderItems(Request $request, ShoppingList $shoppingList): RedirectResponse
    {
        Gate::authorize('update', $shoppingList);
        $validated = $request->validate([
            'category' => ['required', 'string', $this->sectionOn($shoppingList)],
            'items' => ['required', 'array', 'max:500'],
            'items.*' => ['integer', 'distinct', Rule::exists('shopping_list_items', 'id')->where('shopping_list_id', $shoppingList->id)],
        ]);
        $items = $shoppingList->items()->whereKey($validated['items'])->get()->keyBy('id');

        DB::transaction(function () use ($validated, $items): void {
            foreach (array_values($validated['items']) as $position => $id) {
                $this->placeItem($items[$id], $validated['category'], $position);
            }
        });

        return back();
    }

    public function storeSection(Request $request, ShoppingList $shoppingList): RedirectResponse
    {
        Gate::authorize('update', $shoppingList);

        $shoppingList->sections()->create($this->validateSection($request, $shoppingList));

        return back();
    }

    public function updateSection(Request $request, ShoppingListSection $section): RedirectResponse
    {
        Gate::authorize('update', $section->list);

        $section->update($this->validateSection($request, $section->list, $section));

        return back();
    }

    /**
     * Its items go back to their built-in sections.
     */
    public function destroySection(ShoppingListSection $section): RedirectResponse
    {
        Gate::authorize('update', $section->list);

        $section->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Section deleted. Its items went back to their usual sections.')]);

        return back();
    }

    /**
     * @return array{name: string}
     */
    private function validateSection(Request $request, ShoppingList $list, ?ShoppingListSection $section = null): array
    {
        /** @var array{name: string} */
        return $request->validate([
            'name' => [
                'required', 'string', 'max:64',
                Rule::unique('shopping_list_sections', 'name')->where('shopping_list_id', $list->id)->ignore($section?->id),
                Rule::notIn(array_map(fn (ShoppingCategory $category): string => $category->label(), ShoppingCategory::cases())),
            ],
        ], ['name.unique' => __('This list already has that section.'), 'name.not_in' => __('That is already one of the usual sections.')]);
    }

    /**
     * A built-in category, or one of this list's own sections.
     */
    private function sectionOn(ShoppingList $list): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($list): void {
            if (! is_string($value) || ($this->customSection($list, $value) === null && ShoppingCategory::tryFrom($value) === null)) {
                $fail(__('Choose one of the list’s sections.'));
            }
        };
    }

    private function customSection(ShoppingList $list, string $key): ?ShoppingListSection
    {
        if (! str_starts_with($key, ShoppingListSection::KEY_PREFIX)) {
            return null;
        }

        return $list->sections()->whereKey((int) substr($key, strlen(ShoppingListSection::KEY_PREFIX)))->first();
    }

    private function placeItem(ShoppingListItem $item, string $key, int $position): void
    {
        $section = $this->customSection($item->list, $key);

        if ($section !== null) {
            $item->update(['section_id' => $section->id, 'position' => $position]);

            return;
        }

        $category = ShoppingCategory::from($key);
        $moved = $item->section_id !== null || $item->category !== $category;
        $item->update(['section_id' => null, 'category' => $category, 'position' => $position]);

        if ($moved) {
            $this->rememberCategory($item, $category);
        }
    }

    private function rememberCategory(ShoppingListItem $item, ShoppingCategory $category): void
    {
        $key = ShoppingCategorizer::key($item->name);
        $choice = ShoppingCategoryChoice::query()->where('household_id', $item->list->household_id)->where('item_key', $key)->first()
            ?? new ShoppingCategoryChoice;
        $choice->forceFill(['household_id' => $item->list->household_id, 'item_key' => $key, 'category' => $category])->save();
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
