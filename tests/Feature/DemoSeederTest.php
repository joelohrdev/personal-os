<?php

use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    Storage::fake('local');
});

test('the demo seeder builds a household the three demo accounts can sign in to', function () {
    $this->seed(DemoSeeder::class);

    $owner = User::query()->where('email', 'demo@example.com')->sole();
    $household = $owner->currentHousehold();

    expect($household?->name)->toBe('The Riveras')
        ->and(User::query()->where('email', 'alex@example.com')->sole()->roleIn($household))->toBe(HouseholdRole::Adult)
        ->and(User::query()->where('email', 'sam@example.com')->sole()->roleIn($household))->toBe(HouseholdRole::Member)
        ->and(Task::query()->forHousehold($household)->count())->toBeGreaterThan(5)
        ->and(CalendarEvent::query()->forHousehold($household)->count())->toBeGreaterThan(5);

    $this->post(route('login.store'), ['email' => 'sam@example.com', 'password' => DemoSeeder::PASSWORD]);
    $this->assertAuthenticated();

    $this->actingAs($owner)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('overdueTasks', 1)
            ->has('bills', 3));

    foreach (['tasks.index', 'calendar.index', 'family.index', 'bills.index', 'savings.index', 'shopping.index', 'documents.index', 'goals.index', 'habits.index', 'journal.index', 'assets.index', 'inbox.index'] as $page) {
        $this->actingAs($owner)->get(route($page))->assertOk();
    }
});

test('running the demo seeder twice changes nothing the second time', function () {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(User::query()->where('email', 'demo@example.com')->count())->toBe(1);
});
