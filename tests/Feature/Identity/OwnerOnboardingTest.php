<?php

use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function answerOwnerPrompts(mixed $test, array $overrides = []): mixed
{
    $answers = [
        'name' => 'Sam Owner',
        'email' => 'Sam@Example.com',
        'household' => 'Home',
        'timezone' => 'America/Denver',
        'password' => 'a-long-password',
        'confirmation' => 'a-long-password',
        ...$overrides,
    ];

    return $test->artisan('app:create-owner')
        ->expectsQuestion('Your name', $answers['name'])
        ->expectsQuestion('Email address', $answers['email'])
        ->expectsQuestion('Household name', $answers['household'])
        ->expectsQuestion('Timezone', $answers['timezone'])
        ->expectsQuestion('Password', $answers['password'])
        ->expectsQuestion('Confirm password', $answers['confirmation']);
}

test('public registration is not available', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['email' => 'intruder@example.com'])->assertNotFound();

    $this->assertDatabaseEmpty('users');
});

test('the command creates a verified owner with a household and an audit entry', function () {
    answerOwnerPrompts($this)->assertSuccessful();

    $owner = User::query()->sole();
    $household = Household::query()->sole();

    expect($owner->email)->toBe('sam@example.com')
        ->and($owner->timezone)->toBe('America/Denver')
        ->and($owner->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('a-long-password', $owner->password))->toBeTrue()
        ->and($owner->roleIn($household))->toBe(HouseholdRole::Owner)
        ->and($household->auditLogs()->sole()->action)->toBe(AuditAction::HouseholdCreated);
});

test('the command creates nothing from invalid answers', function (array $overrides) {
    answerOwnerPrompts($this, $overrides)->assertFailed();

    $this->assertDatabaseEmpty('users');
    $this->assertDatabaseEmpty('households');
})->with([
    'mismatched password' => [['confirmation' => 'something-else']],
    'unknown timezone' => [['timezone' => 'Mars/Olympus']],
    'invalid email' => [['email' => 'not-an-email']],
]);

test('the command refuses to create a second owner', function () {
    Household::factory()->create();

    $this->artisan('app:create-owner')->assertFailed();

    $this->assertDatabaseCount('households', 1);
});
