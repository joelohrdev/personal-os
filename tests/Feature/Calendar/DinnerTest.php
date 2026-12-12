<?php

use App\Domains\Calendar\Models\Dinner;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

function plannedDinners(Household $household): array
{
    return Dinner::query()->forHousehold($household)->orderBy('served_on')->get()
        ->map(fn (Dinner $dinner): array => [$dinner->served_on->toDateString(), $dinner->title, $dinner->notes])
        ->all();
}

test('any household member plans a dinner, changes it, and clears it', function () {
    $member = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);

    $this->actingAs($member)->put(route('calendar.dinners.update', '2026-12-14'), ['title' => 'Tacos'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->put(route('calendar.dinners.update', '2026-12-14'), ['title' => 'Chili', 'notes' => 'Thaw the beef'])->assertSessionHasNoErrors();

    expect(plannedDinners($this->household))->toBe([['2026-12-14', 'Chili', 'Thaw the beef']]);

    $this->actingAs($member)->delete(route('calendar.dinners.destroy', '2026-12-14'))->assertRedirect();

    expect(plannedDinners($this->household))->toBe([]);
});

test('a dinner needs a title and a real date', function () {
    $this->actingAs($this->owner)
        ->put(route('calendar.dinners.update', '2026-12-14'), ['title' => ''])
        ->assertSessionHasErrors('title');

    $this->actingAs($this->owner)
        ->put(route('calendar.dinners.update', '2026-02-30'), ['title' => 'Tacos'])
        ->assertNotFound();

    expect(plannedDinners($this->household))->toBe([]);
});

test('the calendar shows only this household\'s dinners in the dates on screen', function () {
    $other = Household::factory()->create();
    Dinner::query()->forceCreate(['household_id' => $this->household->id, 'served_on' => '2026-12-14', 'title' => 'Tacos']);
    Dinner::query()->forceCreate(['household_id' => $this->household->id, 'served_on' => '2026-12-28', 'title' => 'Leftovers']);
    Dinner::query()->forceCreate(['household_id' => $other->id, 'served_on' => '2026-12-15', 'title' => 'Not ours']);

    $this->actingAs($this->owner)
        ->get(route('calendar.index', ['view' => 'week', 'date' => '2026-12-14']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dinners', ['2026-12-14' => ['title' => 'Tacos', 'notes' => null]]));
});

test('clearing a dinner leaves other households\' dinners on that day alone', function () {
    $other = Household::factory()->create();
    Dinner::query()->forceCreate(['household_id' => $other->id, 'served_on' => '2026-12-14', 'title' => 'Not ours']);

    $this->actingAs($this->owner)->delete(route('calendar.dinners.destroy', '2026-12-14'))->assertRedirect();

    expect(plannedDinners($other))->toBe([['2026-12-14', 'Not ours', null]]);
});
