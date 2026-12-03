<?php

use App\Domains\Family\Models\FamilyMember;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

$profile = ['name' => 'Alex', 'relationship' => 'child', 'color' => '#16a34a', 'birthday' => '2018-05-04'];

test('guests are sent to log in', function () {
    $this->get(route('family.index'))->assertRedirect(route('login'));
});

test('the owner adds a profile without creating a login account', function () use ($profile) {
    $household = Household::factory()->create();

    $this->actingAs($household->owner)
        ->post(route('family.store'), [...$profile, 'household_id' => 999])
        ->assertRedirect(route('family.index'));

    $member = FamilyMember::query()->sole();

    expect($member->household_id)->toBe($household->id)
        ->and($member->birthday->toDateString())->toBe('2018-05-04')
        ->and(User::query()->count())->toBe(1);
});

test('only the household\'s own people are listed', function () {
    $mine = FamilyMember::factory()->create();
    FamilyMember::factory()->create();

    $this->actingAs($mine->household->owner)
        ->get(route('family.index'))
        ->assertInertia(fn (Assert $page) => $page->has('members', 1)->where('members.0.id', $mine->id));
});

test('another household\'s profile is not found', function (string $method, string $route) use ($profile) {
    $intruder = Household::factory()->create()->owner;
    $target = FamilyMember::factory()->create(['name' => 'Original']);

    $this->actingAs($intruder)->{$method}(route($route, $target), $profile)->assertNotFound();

    expect($target->refresh()->name)->toBe('Original');
})->with([
    ['get', 'family.show'],
    ['patch', 'family.update'],
    ['delete', 'family.destroy'],
]);

test('members can read profiles but not change them', function () use ($profile) {
    $target = FamilyMember::factory()->create();
    $reader = User::factory()->create();
    $target->household->memberships()->create(['user_id' => $reader->id, 'role' => HouseholdRole::Member]);

    $this->actingAs($reader)->get(route('family.show', $target))->assertOk();
    $this->actingAs($reader)->post(route('family.store'), $profile)->assertForbidden();
    $this->actingAs($reader)->delete(route('family.destroy', $target))->assertForbidden();
});

test('invalid profiles are rejected', function (string $field, string $value) use ($profile) {
    $this->actingAs(Household::factory()->create()->owner)
        ->post(route('family.store'), [...$profile, $field => $value])
        ->assertSessionHasErrors($field);
})->with([
    ['name', ''],
    ['relationship', 'pet'],
    ['color', 'blue'],
    ['birthday', '2999-01-01'],
]);

test('the owner can delete a profile', function () {
    $member = FamilyMember::factory()->create();

    $this->actingAs($member->household->owner)->delete(route('family.destroy', $member))->assertRedirect(route('family.index'));

    expect($member->fresh())->toBeNull();
});
