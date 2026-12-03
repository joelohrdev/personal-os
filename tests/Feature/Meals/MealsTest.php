<?php

use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Meals\Models\MealPlanEntry;
use App\Domains\Meals\Models\Recipe;
use App\Domains\Meals\Models\ShoppingList;
use App\Domains\Meals\Models\ShoppingListItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC')); // Thursday 09:00 in Chicago
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

function recipeFor(array $attributes = []): Recipe
{
    return Recipe::factory()->create(['household_id' => test()->household->id, ...$attributes]);
}

function memberOfHousehold(): User
{
    $member = User::factory()->create();
    test()->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);

    return $member;
}

/**
 * @return list<string>
 */
function openItems(ShoppingList $list): array
{
    return $list->items()->whereNull('checked_at')->orderBy('id')->pluck('name')->all();
}

test('the meal plan shows the household\'s meals for the week starting Monday', function () {
    $recipe = recipeFor(['title' => 'Chili']);
    $this->actingAs($this->owner)->post(route('meals.store'), ['planned_on' => '2026-12-02', 'slot' => 'dinner', 'recipe_id' => $recipe->id])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('meals.store'), ['planned_on' => '2026-12-02', 'slot' => 'breakfast', 'title' => 'Porridge'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('meals.store'), ['planned_on' => '2026-12-07', 'slot' => 'lunch', 'title' => 'Next week'])->assertSessionHasNoErrors();
    MealPlanEntry::query()->forceCreate(['household_id' => Household::factory()->create()->id, 'planned_on' => '2026-12-02', 'slot' => 'lunch', 'title' => 'Theirs']);

    $this->actingAs($this->owner)->get(route('meals.index', ['week' => '2026-12-04']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('meals/index')
            ->where('week.start', '2026-11-30')
            ->where('week.next', '2026-12-07')
            ->has('entries', 2)
            ->where('entries.0.title', 'Porridge')
            ->where('entries.1.title', 'Chili')
            ->where('entries.1.recipe_id', $recipe->id));
});

test('a planned meal needs a name or one of the household\'s recipes', function (Closure $input, string $field) {
    $this->actingAs($this->owner)
        ->post(route('meals.store'), ['planned_on' => '2026-12-02', 'slot' => 'dinner', ...$input()])
        ->assertSessionHasErrors($field);
})->with([
    'nothing' => [fn () => [], 'title'],
    'another household\'s recipe' => [fn () => ['recipe_id' => Recipe::factory()->create()->id], 'recipe_id'],
    'bad slot' => [fn () => ['title' => 'x', 'slot' => 'brunch'], 'slot'],
]);

test('a recipe\'s ingredients go onto the default list once, without bullets', function () {
    $recipe = recipeFor(['ingredients' => "- 2 onions\n\n* Garlic\n1. Rice\ngarlic"]);

    $this->actingAs($this->owner)->post(route('recipes.shop', $recipe))->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('recipes.shop', $recipe))->assertSessionHasNoErrors();

    $list = ShoppingList::query()->sole();

    expect($list->name)->toBe('Groceries')
        ->and(openItems($list))->toBe(['2 onions', 'Garlic', 'Rice']);

    $this->actingAs($this->owner)->get(route('shopping.show', $list))
        ->assertInertia(fn (Assert $page) => $page
            ->component('shopping/show')
            ->has('items', 3)
            ->where('items.0.recipe.title', $recipe->title));
});

test('the week\'s planned recipes fill a chosen list', function () {
    $list = ShoppingList::query()->forceCreate(['household_id' => $this->household->id, 'name' => 'Costco']);
    $chili = recipeFor(['ingredients' => "Beans\nBeef"]);
    $tacos = recipeFor(['ingredients' => "Beef\nTortillas"]);
    $outside = recipeFor(['ingredients' => 'Not this week']);
    foreach ([[$chili, '2026-11-30'], [$tacos, '2026-12-06'], [$outside, '2026-12-07']] as [$recipe, $date]) {
        MealPlanEntry::query()->forceCreate(['household_id' => $this->household->id, 'planned_on' => $date, 'slot' => 'dinner', 'recipe_id' => $recipe->id, 'title' => $recipe->title]);
    }

    $this->actingAs($this->owner)->post(route('meals.shop'), ['week' => '2026-12-03', 'shopping_list_id' => $list->id])->assertSessionHasNoErrors();

    expect(openItems($list))->toEqualCanonicalizing(['Beans', 'Beef', 'Tortillas']);
});

test('household members share lists: they add, tick off and clear, but only the owner deletes a list', function () {
    $member = memberOfHousehold();
    $list = ShoppingList::defaultFor($this->household);

    $this->actingAs($member)->post(route('shopping.items.store', $list), ['name' => 'Milk', 'quantity' => '2 L'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('shopping.items.store', $list), ['name' => 'milk'])->assertSessionHasNoErrors();

    $item = ShoppingListItem::query()->sole();
    expect($item->quantity)->toBe('2 L');

    $this->actingAs($member)->patch(route('shopping.items.update', $item), ['checked' => true])->assertSessionHasNoErrors();
    expect($item->refresh()->checked_at)->not->toBeNull();

    $this->actingAs($member)->post(route('shopping.clear', $list));
    expect(ShoppingListItem::query()->count())->toBe(0);

    $this->actingAs($member)->delete(route('shopping.destroy', $list))->assertForbidden();
    $this->actingAs($member)->post(route('recipes.store'), ['title' => 'x'])->assertForbidden();
});

test('a ticked-off item can be added again', function () {
    $list = ShoppingList::defaultFor($this->household);
    $list->items()->create(['name' => 'Eggs'])->forceFill(['checked_at' => now()])->save();

    $this->actingAs($this->owner)->post(route('shopping.items.store', $list), ['name' => 'Eggs']);

    expect(openItems($list))->toBe(['Eggs']);
});

test('recipe links must be web addresses', function (string $url, bool $valid) {
    $response = $this->actingAs($this->owner)->post(route('recipes.store'), ['title' => 'Soup', 'source_url' => $url]);

    $valid ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('source_url');
})->with([
    'https' => ['https://example.com/soup', true],
    'script' => ['javascript:alert(1)', false],
]);

test('another household\'s recipes, meals and lists are not found', function (string $method, Closure $route) {
    $this->actingAs(Household::factory()->create()->owner)
        ->{$method}($route(), ['title' => 'x', 'name' => 'x', 'checked' => true])
        ->assertNotFound();
})->with([
    ['get', fn () => route('recipes.show', recipeFor())],
    ['put', fn () => route('recipes.update', recipeFor())],
    ['post', fn () => route('recipes.shop', recipeFor())],
    ['delete', fn () => route('meals.destroy', MealPlanEntry::query()->forceCreate(['household_id' => test()->household->id, 'planned_on' => '2026-12-02', 'slot' => 'dinner', 'title' => 'x']))],
    ['get', fn () => route('shopping.show', ShoppingList::defaultFor(test()->household))],
    ['post', fn () => route('shopping.items.store', ShoppingList::defaultFor(test()->household))],
    ['patch', fn () => route('shopping.items.update', ShoppingList::defaultFor(test()->household)->items()->create(['name' => 'x']))],
    ['post', fn () => route('shopping.clear', ShoppingList::defaultFor(test()->household))],
]);

test('ingredients cannot be added to another household\'s list', function () {
    $theirs = ShoppingList::defaultFor(Household::factory()->create());

    $this->actingAs($this->owner)->post(route('recipes.shop', recipeFor()), ['shopping_list_id' => $theirs->id])->assertSessionHasErrors('shopping_list_id');

    expect($theirs->items()->count())->toBe(0);
});
