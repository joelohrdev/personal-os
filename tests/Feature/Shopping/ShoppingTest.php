<?php

use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Shopping\Models\ShoppingCategoryChoice;
use App\Domains\Shopping\Models\ShoppingList;
use App\Domains\Shopping\Models\ShoppingListItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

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

test('an item\'s name and quantity can be edited, and it stays in its section', function () {
    $list = ShoppingList::defaultFor($this->household);
    $item = $list->items()->create(['name' => 'Milk', 'quantity' => '1 L', 'category' => 'dairy_eggs']);

    $this->actingAs(memberOfHousehold())
        ->put(route('shopping.items.edit', $item), ['name' => 'Oat milk', 'quantity' => ''])
        ->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->name)->toBe('Oat milk')
        ->and($item->quantity)->toBeNull()
        ->and($item->category->value)->toBe('dairy_eggs');
});

test('an item cannot be edited to have no name', function () {
    $item = ShoppingList::defaultFor($this->household)->items()->create(['name' => 'Milk']);

    $this->actingAs($this->owner)->put(route('shopping.items.edit', $item), ['name' => ''])->assertSessionHasErrors('name');

    expect($item->refresh()->name)->toBe('Milk');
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
    ['put', fn () => route('shopping.items.edit', ShoppingList::defaultFor(test()->household)->items()->create(['name' => 'x']))],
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
    ['2 boxes of Cheerios', 'cereal'],
    ['Granola bars', 'snacks'],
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

test('new items go to the end of their section, and dragging sets the order shown', function () {
    $list = ShoppingList::defaultFor($this->household);
    $this->actingAs($this->owner);
    foreach (['Milk', 'Eggs', 'Butter'] as $name) {
        $this->post(route('shopping.items.store', $list), ['name' => $name]);
    }
    [$milk, $eggs, $butter] = $list->items()->orderBy('id')->get()->all();

    $shown = fn () => $this->get(route('shopping.show', $list))->inertiaProps('items');
    expect(collect($shown())->pluck('name')->all())->toBe(['Milk', 'Eggs', 'Butter']);

    $this->put(route('shopping.items.order', $list), ['category' => 'dairy_eggs', 'items' => [$butter->id, $milk->id, $eggs->id]])
        ->assertRedirect()->assertSessionHasNoErrors();

    expect(collect($shown())->pluck('name')->all())->toBe(['Butter', 'Milk', 'Eggs']);
});

test('dragging an item into another section moves it there and is remembered like a move', function () {
    $list = ShoppingList::defaultFor($this->household);
    $this->actingAs($this->owner);
    $this->post(route('shopping.items.store', $list), ['name' => 'Treats']);
    $this->post(route('shopping.items.store', $list), ['name' => 'Kibble']);
    $treats = $list->items()->where('name', 'Treats')->sole();
    $kibble = $list->items()->where('name', 'Kibble')->sole();
    $kibble->update(['category' => 'pets']);

    $this->put(route('shopping.items.order', $list), ['category' => 'pets', 'items' => [$treats->id, $kibble->id]])->assertSessionHasNoErrors();

    expect($treats->refresh()->category->value)->toBe('pets')
        ->and([$treats->position, $kibble->refresh()->position])->toBe([0, 1]);

    $treats->delete();
    $this->post(route('shopping.items.store', $list), ['name' => 'treats']);
    expect($list->items()->where('name', 'treats')->sole()->category->value)->toBe('pets');
});

test('only items on the list can be ordered, by its household', function () {
    $list = ShoppingList::defaultFor($this->household);
    $item = $list->items()->create(['name' => 'Milk', 'category' => 'dairy_eggs', 'position' => 4]);
    $other = Household::factory()->create();
    $theirItem = ShoppingList::defaultFor($other)->items()->create(['name' => 'Eggs', 'category' => 'dairy_eggs']);

    $this->actingAs($this->owner)
        ->put(route('shopping.items.order', $list), ['category' => 'dairy_eggs', 'items' => [$theirItem->id, $item->id]])
        ->assertSessionHasErrors('items.0');
    $this->put(route('shopping.items.order', $list), ['category' => 'garden', 'items' => [$item->id]])->assertSessionHasErrors('category');
    $this->actingAs($other->owner)->put(route('shopping.items.order', $list), ['category' => 'pets', 'items' => [$item->id]])->assertNotFound();

    expect($item->refresh()->only('position'))->toBe(['position' => 4])
        ->and($theirItem->refresh()->position)->toBe(0);
});

test('a list can have its own sections, offered first, and items can be moved or dragged into them', function () {
    $list = ShoppingList::defaultFor($this->household);
    $otherList = ShoppingList::query()->forceCreate(['household_id' => $this->household->id, 'name' => 'Hardware']);
    $this->actingAs($this->owner);
    $this->post(route('shopping.items.store', $list), ['name' => 'Milk']);
    $this->post(route('shopping.items.store', $list), ['name' => 'Bread']);
    [$milk, $bread] = $list->items()->orderBy('id')->get()->all();

    $this->post(route('shopping.sections.store', $list), ['name' => 'Costco'])->assertSessionHasNoErrors();
    $costco = $list->sections()->sole();

    $this->patch(route('shopping.items.category', $milk), ['category' => $costco->key()])->assertSessionHasNoErrors();
    $this->put(route('shopping.items.order', $list), ['category' => $costco->key(), 'items' => [$bread->id, $milk->id]])->assertSessionHasNoErrors();

    $this->get(route('shopping.show', $list))->assertInertia(fn (Assert $page) => $page
        ->where('categories.0', ['value' => $costco->key(), 'label' => 'Costco', 'id' => $costco->id])
        ->where('categories.1.value', 'produce')
        ->where('items', fn ($items) => collect($items)->map(fn ($item) => [$item['name'], $item['category']])->all() === [['Bread', $costco->key()], ['Milk', $costco->key()]]));
    $this->get(route('shopping.show', $otherList))->assertInertia(fn (Assert $page) => $page->where('categories.0.value', 'produce'));

    expect(ShoppingCategoryChoice::query()->count())->toBe(0)
        ->and($milk->refresh()->category->value)->toBe('dairy_eggs');
});

test('deleting a section sends its items back to their usual sections', function () {
    $list = ShoppingList::defaultFor($this->household);
    $section = $list->sections()->create(['name' => 'Party']);
    $item = $list->items()->create(['name' => 'Milk', 'category' => 'dairy_eggs', 'section_id' => $section->id]);

    $this->actingAs($this->owner)->delete(route('shopping.sections.destroy', $section))->assertRedirect();

    expect($item->refresh()->section_id)->toBeNull()
        ->and($item->sectionKey())->toBe('dairy_eggs');
});

test('section names are checked, and another list\'s or household\'s sections cannot be used', function () {
    $list = ShoppingList::defaultFor($this->household);
    $section = $list->sections()->create(['name' => 'Costco']);
    $item = $list->items()->create(['name' => 'Milk', 'category' => 'dairy_eggs']);
    $otherList = ShoppingList::query()->forceCreate(['household_id' => $this->household->id, 'name' => 'Hardware']);
    $elsewhere = $otherList->sections()->create(['name' => 'Aisle 9']);
    $outsider = Household::factory()->create()->owner;
    $this->actingAs($this->owner);

    $this->post(route('shopping.sections.store', $list), ['name' => 'Costco'])->assertSessionHasErrors('name');
    $this->post(route('shopping.sections.store', $list), ['name' => 'Produce'])->assertSessionHasErrors('name');
    $this->post(route('shopping.sections.store', $otherList), ['name' => 'Costco'])->assertSessionHasNoErrors();
    $this->patch(route('shopping.items.category', $item), ['category' => $elsewhere->key()])->assertSessionHasErrors('category');
    $this->put(route('shopping.items.order', $list), ['category' => 'section-999', 'items' => [$item->id]])->assertSessionHasErrors('category');

    $this->actingAs($outsider)->post(route('shopping.sections.store', $list), ['name' => 'Mine'])->assertNotFound();
    $this->actingAs($outsider)->patch(route('shopping.sections.update', $section), ['name' => 'Mine'])->assertNotFound();
    $this->actingAs($outsider)->delete(route('shopping.sections.destroy', $section))->assertNotFound();

    expect($item->refresh()->section_id)->toBeNull()
        ->and($section->refresh()->name)->toBe('Costco');
});
