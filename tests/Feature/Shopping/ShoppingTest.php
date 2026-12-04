<?php

use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Shopping\Models\ShoppingList;
use App\Domains\Shopping\Models\ShoppingListItem;
use App\Models\User;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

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
});

test('a ticked-off item can be added again', function () {
    $list = ShoppingList::defaultFor($this->household);
    $list->items()->create(['name' => 'Eggs'])->forceFill(['checked_at' => now()])->save();

    $this->actingAs($this->owner)->post(route('shopping.items.store', $list), ['name' => 'Eggs']);

    expect(openItems($list))->toBe(['Eggs']);
});

test('another household\'s lists and items are not found', function (string $method, Closure $route) {
    $this->actingAs(Household::factory()->create()->owner)
        ->{$method}($route(), ['name' => 'x', 'checked' => true])
        ->assertNotFound();
})->with([
    ['get', fn () => route('shopping.show', ShoppingList::defaultFor(test()->household))],
    ['post', fn () => route('shopping.items.store', ShoppingList::defaultFor(test()->household))],
    ['patch', fn () => route('shopping.items.update', ShoppingList::defaultFor(test()->household)->items()->create(['name' => 'x']))],
    ['post', fn () => route('shopping.clear', ShoppingList::defaultFor(test()->household))],
]);

test('the meal plan and recipes are gone', function (string $path) {
    $this->actingAs($this->owner)->get($path)->assertNotFound();
})->with(['/meals', '/recipes']);

test('items go into their store section as they are added', function (string $name, string $section) {
    $list = ShoppingList::defaultFor($this->household);

    $this->actingAs($this->owner)->post(route('shopping.items.store', $list), ['name' => $name]);

    expect(ShoppingListItem::query()->sole()->category->value)->toBe($section);
})->with([
    ['Apples', 'produce'],
    ['2 bags of frozen peas', 'frozen'],
    ['Peanut butter', 'pantry'],
    ['Greek yogurt', 'dairy_eggs'],
    ['Orange juice', 'beverages'],
    ['Chicken breasts', 'meat_seafood'],
    ['Toilet paper', 'household'],
    ['Cat litter', 'pets'],
    ['Something unusual', 'other'],
]);

test('moving an item to another section is remembered for that household only', function () {
    $member = memberOfHousehold();
    $list = ShoppingList::defaultFor($this->household);
    $this->actingAs($member)->post(route('shopping.items.store', $list), ['name' => 'Treats']);
    $item = ShoppingListItem::query()->sole();
    expect($item->category->value)->toBe('snacks');

    $this->actingAs($member)->patch(route('shopping.items.category', $item), ['category' => 'pets'])->assertRedirect()->assertSessionHasNoErrors();
    expect($item->refresh()->category->value)->toBe('pets');

    $item->delete();
    $this->actingAs($this->owner)->post(route('shopping.items.store', $list), ['name' => 'treat']);
    expect(ShoppingListItem::query()->sole()->category->value)->toBe('pets');

    $other = Household::factory()->create();
    $theirList = ShoppingList::defaultFor($other);
    $this->actingAs($other->owner)->post(route('shopping.items.store', $theirList), ['name' => 'Treats']);
    expect($theirList->items()->sole()->category->value)->toBe('snacks');
});

test('items cannot be moved to an unknown section or on another household\'s list', function () {
    $list = ShoppingList::defaultFor($this->household);
    $item = $list->items()->create(['name' => 'Milk', 'category' => 'dairy_eggs']);
    $outsider = Household::factory()->create()->owner;

    $this->actingAs($this->owner)->patch(route('shopping.items.category', $item), ['category' => 'garden'])->assertSessionHasErrors('category');
    $this->actingAs($outsider)->patch(route('shopping.items.category', $item), ['category' => 'pets'])->assertNotFound();

    expect($item->refresh()->category->value)->toBe('dairy_eggs');
});

test('a list page offers the household\'s open lists to switch to, plus the list being viewed', function () {
    $groceries = ShoppingList::defaultFor($this->household);
    $club = ShoppingList::query()->forceCreate(['household_id' => $this->household->id, 'name' => 'Club']);
    $old = ShoppingList::query()->forceCreate(['household_id' => $this->household->id, 'name' => 'Old', 'archived_at' => now()]);
    ShoppingList::query()->forceCreate(['household_id' => Household::factory()->create()->id, 'name' => 'Neighbours']);
    $club->items()->forceCreate(['name' => 'Paper towels']);

    $switchable = fn (ShoppingList $viewing) => $this->actingAs($this->owner)->get(route('shopping.show', $viewing))
        ->inertiaProps('lists');

    expect(collect($switchable($groceries))->map(fn ($list) => [$list['name'], $list['open_count']])->all())
        ->toBe([[$groceries->name, 0], ['Club', 1]])
        ->and(collect($switchable($old))->pluck('name')->all())->toBe([$groceries->name, 'Club', 'Old']);
});
