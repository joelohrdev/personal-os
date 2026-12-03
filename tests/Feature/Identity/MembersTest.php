<?php

use App\Domains\Family\Models\FamilyMember;
use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Identity\Models\HouseholdInvitation;
use App\Domains\Identity\Notifications\HouseholdInvitationNotification;
use App\Domains\Journal\Models\JournalEntry;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    Notification::fake();
    $this->household = Household::factory()->create(['name' => 'The Lohrs']);
    $this->owner = $this->household->owner;
});

/**
 * Invite someone as the owner and return the token from the emailed link.
 */
function inviteToken(string $email, string $role = 'adult'): string
{
    test()->actingAs(test()->owner)->post(route('household.invitations.store'), ['email' => $email, 'role' => $role])->assertSessionHasNoErrors();
    $url = null;

    Notification::assertSentTo(new AnonymousNotifiable, HouseholdInvitationNotification::class, function (HouseholdInvitationNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($email, &$url) {
        $url = $notification->url;

        return $notifiable->routes['mail'] === $email;
    });

    auth()->logout();

    return basename((string) $url);
}

function joinedMember(HouseholdRole $role): User
{
    $user = User::factory()->create();
    test()->household->memberships()->create(['user_id' => $user->id, 'role' => $role]);

    return $user;
}

test('an invited person creates their account and joins with the chosen role', function () {
    $token = inviteToken('sam@example.com');

    expect(HouseholdInvitation::query()->sole()->token_hash)->toBe(hash('sha256', $token));

    $this->get(route('invitations.show', $token))
        ->assertInertia(fn (Assert $page) => $page->component('auth/invitation')->where('household', 'The Lohrs')->where('accountExists', false));

    $this->post(route('invitations.accept', $token), ['name' => 'Sam', 'password' => 'password', 'password_confirmation' => 'password'])
        ->assertRedirect(route('dashboard'));

    $sam = User::query()->where('email', 'sam@example.com')->sole();

    expect($sam->roleIn($this->household))->toBe(HouseholdRole::Adult)
        ->and($sam->hasVerifiedEmail())->toBeTrue()
        ->and($sam->currentHousehold()?->is($this->household))->toBeTrue()
        ->and($this->household->auditLogs()->where('action', AuditAction::MemberJoined)->exists())->toBeTrue();
    $this->assertAuthenticatedAs($sam);

    $this->post(route('invitations.accept', $token), ['name' => 'Again', 'password' => 'password', 'password_confirmation' => 'password'])->assertNotFound();
});

test('an existing account joins after signing in, and can switch back to its own household', function () {
    $existing = Household::factory()->create()->owner;
    $token = inviteToken($existing->email, 'member');

    $this->post(route('invitations.accept', $token), ['name' => 'x', 'password' => 'password', 'password_confirmation' => 'password'])->assertRedirect(route('login'));

    $this->actingAs($existing)->post(route('invitations.accept', $token))->assertRedirect(route('dashboard'));

    expect($existing->refresh()->currentHousehold()?->is($this->household))->toBeTrue()
        ->and($existing->roleIn($this->household))->toBe(HouseholdRole::Member);

    $own = $existing->householdMemberships()->where('household_id', '!=', $this->household->id)->sole()->household_id;
    $this->actingAs($existing)->post(route('household.switch'), ['household_id' => $own]);

    expect($existing->refresh()->currentHousehold()?->id)->toBe($own);

    $this->actingAs($existing)->post(route('household.switch'), ['household_id' => Household::factory()->create()->id])->assertNotFound();
});

test('an invitation only works for the invited email and until it expires', function () {
    $token = inviteToken('sam@example.com');
    $someoneElse = User::factory()->create();

    $this->actingAs($someoneElse)->post(route('invitations.accept', $token))->assertSessionHasErrors('invitation');
    expect($someoneElse->roleIn($this->household))->toBeNull();

    $this->travel(HouseholdInvitation::VALID_DAYS + 1)->days();
    $this->get(route('invitations.show', $token))->assertNotFound();
    $this->get(route('invitations.show', 'made-up-token'))->assertNotFound();
});

test('only the owner manages members, and the owner role cannot be given or taken', function () {
    $adult = joinedMember(HouseholdRole::Adult);
    $member = joinedMember(HouseholdRole::Member);

    $this->actingAs($adult)->post(route('household.invitations.store'), ['email' => 'x@example.com', 'role' => 'adult'])->assertForbidden();
    $this->actingAs($adult)->patch(route('household.members.update', $member), ['role' => 'adult'])->assertForbidden();
    $this->actingAs($this->owner)->post(route('household.invitations.store'), ['email' => 'x@example.com', 'role' => 'owner'])->assertSessionHasErrors('role');
    $this->actingAs($this->owner)->patch(route('household.members.update', $member), ['role' => 'owner'])->assertSessionHasErrors('role');
    $this->actingAs($this->owner)->delete(route('household.members.destroy', $this->owner))->assertSessionHasErrors('member');
    $this->actingAs($this->owner)->post(route('household.invitations.store'), ['email' => $member->email, 'role' => 'adult'])->assertSessionHasErrors('email');

    $this->actingAs($this->owner)->patch(route('household.members.update', $member), ['role' => 'adult'])->assertSessionHasNoErrors();
    expect($member->roleIn($this->household))->toBe(HouseholdRole::Adult);

    $this->actingAs($this->owner)->delete(route('household.members.destroy', $member))->assertSessionHasNoErrors();
    expect($member->roleIn($this->household))->toBeNull();

    $this->actingAs($this->owner)->patch(route('household.members.update', User::factory()->create()), ['role' => 'adult'])->assertNotFound();
});

test('adults edit household records while members only view them', function () {
    $adult = joinedMember(HouseholdRole::Adult);
    $member = joinedMember(HouseholdRole::Member);
    $task = Task::factory()->create(['household_id' => $this->household->id]);

    expect($adult->can('update', $task))->toBeTrue()
        ->and($adult->can('create', Task::class))->toBeTrue()
        ->and($member->can('view', $task))->toBeTrue()
        ->and($member->can('update', $task))->toBeFalse()
        ->and($adult->can('update', $this->household))->toBeFalse();
});

test('journals stay private to their author whatever their role', function () {
    $adult = joinedMember(HouseholdRole::Adult);
    $entry = JournalEntry::factory()->create(['household_id' => $this->household->id, 'user_id' => $this->owner->id]);

    $this->actingAs($adult)->get(route('journal.show', $entry))->assertNotFound();
});

test('a family profile can be linked to one household account', function () {
    $adult = joinedMember(HouseholdRole::Adult);
    $person = FamilyMember::factory()->create(['household_id' => $this->household->id]);
    $input = ['name' => 'Sam', 'relationship' => 'partner', 'color' => '#2563eb'];

    $this->actingAs($this->owner)->put(route('family.update', $person), [...$input, 'user_id' => $adult->id])->assertSessionHasNoErrors();
    expect($person->refresh()->user_id)->toBe($adult->id);

    $this->actingAs($this->owner)->post(route('family.store'), [...$input, 'user_id' => $adult->id])->assertSessionHasErrors('user_id');
    $this->actingAs($this->owner)->put(route('family.update', $person), [...$input, 'user_id' => User::factory()->create()->id])->assertSessionHasErrors('user_id');
});

test('the household page lists members, open invitations and roles for the owner', function () {
    joinedMember(HouseholdRole::Member);
    inviteToken('sam@example.com');

    $this->actingAs($this->owner)->get(route('household.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('members', 2)
            ->where('members.0.is_you', true)
            ->where('invitations.0.email', 'sam@example.com')
            ->has('roles', 2));
});
