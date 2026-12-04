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
