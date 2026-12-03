<?php

use App\Domains\Identity\Actions\RecordAuditEvent;
use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot view or change a household', function () {
    $household = Household::factory()->create(['name' => 'Original']);

    $this->get(route('household.edit'))->assertRedirect(route('login'));
    $this->patch(route('household.update', $household), ['name' => 'Changed'])->assertRedirect(route('login'));

    expect($household->refresh()->name)->toBe('Original');
});

test('the owner sees only their own household', function () {
    Household::factory()->create();
    $household = Household::factory()->create();

    $this->actingAs($household->owner)
        ->get(route('household.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/household')
            ->where('household.id', $household->id)
            ->where('canUpdate', true));
});

test('a user without a household gets not found', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('household.edit'))
        ->assertNotFound();
});

test('the owner can rename the household and only field names are audited', function () {
    $household = Household::factory()->create();

    $this->actingAs($household->owner)
        ->patch(route('household.update', $household), ['name' => 'New name', 'owner_user_id' => 999])
        ->assertRedirect(route('household.edit'));

    $entry = $household->auditLogs()->sole();

    expect($household->refresh()->name)->toBe('New name')
        ->and($household->owner_user_id)->not->toBe(999)
        ->and($entry->action)->toBe(AuditAction::HouseholdUpdated)
        ->and($entry->actor_id)->toBe($household->owner_user_id)
        ->and($entry->safe_metadata)->toBe(['fields' => ['name']]);
});

test('saving without changes records nothing', function () {
    $household = Household::factory()->create();

    $this->actingAs($household->owner)
        ->patch(route('household.update', $household), ['name' => $household->name]);

    $this->assertDatabaseEmpty('audit_logs');
});

test('another household cannot be changed by guessing its id', function () {
    $intruder = Household::factory()->create()->owner;
    $target = Household::factory()->create(['name' => 'Original']);

    $this->actingAs($intruder)
        ->patch(route('household.update', $target), ['name' => 'Hijacked'])
        ->assertNotFound();

    expect($target->refresh()->name)->toBe('Original');
});

test('a member can view but not change the household', function () {
    $household = Household::factory()->create(['name' => 'Original']);
    $member = User::factory()->create();
    $household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);

    $this->actingAs($member)
        ->get(route('household.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', false));

    $this->actingAs($member)
        ->patch(route('household.update', $household), ['name' => 'Changed'])
        ->assertForbidden();

    expect($household->refresh()->name)->toBe('Original');
});

test('a household name is required', function () {
    $household = Household::factory()->create();

    $this->actingAs($household->owner)
        ->patch(route('household.update', $household), ['name' => ''])
        ->assertSessionHasErrors('name');
});

test('an audit entry cannot point at another household', function () {
    app(RecordAuditEvent::class)->handle(
        Household::factory()->create(),
        AuditAction::HouseholdUpdated,
        null,
        Household::factory()->create(),
    );
})->throws(InvalidArgumentException::class);

test('the owner cannot delete their account and orphan the household', function () {
    $owner = Household::factory()->create()->owner;

    $this->actingAs($owner)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertForbidden();

    expect($owner->fresh())->not->toBeNull();
});
