<?php

use App\Domains\Habits\Actions\RecordHabitCompletion;
use App\Domains\Habits\Enums\HabitSchedule;
use App\Domains\Habits\Models\Habit;
use App\Domains\Habits\Models\HabitLog;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC')); // Thursday 09:00 in Chicago
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

function habitFor(array $attributes = []): Habit
{
    return Habit::factory()->create(['household_id' => test()->household->id, 'user_id' => test()->owner->id, ...$attributes]);
}

/**
 * @param  list<string>  $dates
 */
function logDays(Habit $habit, array $dates, ?string $value = null): void
{
    foreach ($dates as $date) {
        app(RecordHabitCompletion::class)->handle($habit, $date, $value);
    }
}

/**
 * @return array<string, mixed>
 */
function statsOf(Habit $habit): array
{
    $stats = [];

    test()->actingAs(test()->owner)->get(route('habits.index'))
        ->assertInertia(function (Assert $page) use ($habit, &$stats) {
            $stats = collect($page->toArray()['props']['habits'])->firstWhere('id', $habit->id)['stats'];
        });

    return $stats;
}

test('habits are created with daily, chosen-day or flexible weekly schedules', function (array $input, array $expected) {
    $this->actingAs($this->owner)
        ->post(route('habits.store'), ['name' => 'Walk', 'target' => 1, 'starts_on' => '2026-12-01', ...$input])
        ->assertSessionHasNoErrors();

    $habit = Habit::query()->sole();

    expect([$habit->schedule->value, $habit->weekdays, $habit->times_per_week])->toBe($expected)
        ->and($habit->user_id)->toBe($this->owner->id);
})->with([
    'daily' => [['schedule' => 'daily', 'weekdays' => [1], 'times_per_week' => 3], ['daily', [], null]],
    'chosen days' => [['schedule' => 'weekdays', 'weekdays' => [5, 1, 3]], ['weekdays', [1, 3, 5], null]],
    'flexible' => [['schedule' => 'weekly', 'times_per_week' => 3], ['weekly', [], 3]],
]);

test('a schedule needs its details', function (array $input, string $field) {
    $this->actingAs($this->owner)
        ->post(route('habits.store'), ['name' => 'Walk', 'target' => 1, 'starts_on' => '2026-12-01', ...$input])
        ->assertSessionHasErrors($field);
})->with([
    'no days chosen' => [['schedule' => 'weekdays'], 'weekdays'],
    'bad day' => [['schedule' => 'weekdays', 'weekdays' => [8]], 'weekdays.0'],
    'no weekly count' => [['schedule' => 'weekly'], 'times_per_week'],
    'zero target' => [['schedule' => 'daily', 'target' => 0], 'target'],
]);

test('each habit has one log per day, and logging again replaces it', function () {
    $habit = habitFor(['target' => 30, 'unit' => 'minutes']);

    $this->actingAs($this->owner)->put(route('habits.logs.update', [$habit, '2026-12-02']), ['value' => 20, 'notes' => 'Short walk'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->put(route('habits.logs.update', [$habit, '2026-12-02']), ['value' => 35])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->put(route('habits.logs.update', [$habit, '2026-12-03']))->assertSessionHasNoErrors();

    expect(HabitLog::query()->orderBy('local_date')->get()->map->only('value', 'notes')->all())->toBe([
        ['value' => '35.00', 'notes' => null],
        ['value' => '30.00', 'notes' => null],
    ]);

    $this->actingAs($this->owner)->delete(route('habits.logs.destroy', [$habit, '2026-12-03']));
    expect(HabitLog::query()->count())->toBe(1);
});

test('days cannot be logged ahead or before the habit started', function (string $date) {
    $habit = habitFor(['starts_on' => '2026-11-20']);

    $this->actingAs($this->owner)->put(route('habits.logs.update', [$habit, $date]))->assertSessionHasErrors('date');

    expect(HabitLog::query()->count())->toBe(0);
})->with([
    'tomorrow in Chicago' => ['2026-12-04'],
    'before the start' => ['2026-11-19'],
]);

test('a daily streak counts done days back from today, and an unfinished today does not break it', function () {
    $habit = habitFor(['starts_on' => '2026-11-01']);
    logDays($habit, ['2026-11-28', '2026-11-30', '2026-12-01', '2026-12-02']);

    expect(statsOf($habit)['streak'])->toBe(3);

    logDays($habit, ['2026-12-03']);
    expect(statsOf($habit)['streak'])->toBe(4);
});

test('a value below the target does not count as done', function () {
    $habit = habitFor(['target' => 30]);
    logDays($habit, ['2026-12-02'], '20');

    $stats = statsOf($habit);

    expect($stats['streak'])->toBe(0)
        ->and(collect($stats['days'])->firstWhere('date', '2026-12-02'))->toMatchArray(['value' => '20.00', 'done' => false]);
});

test('chosen-day habits skip the days they are not expected', function () {
    $habit = habitFor(['schedule' => HabitSchedule::Weekdays, 'weekdays' => [1, 3, 5], 'starts_on' => '2026-11-01']);
    logDays($habit, ['2026-11-25', '2026-11-27', '2026-11-30', '2026-12-02']); // Wed, Fri, Mon, Wed

    $stats = statsOf($habit);

    expect($stats['streak'])->toBe(4)
        ->and($stats['today']['scheduled'])->toBeFalse()
        ->and(collect($stats['days'])->firstWhere('date', '2026-12-02')['scheduled'])->toBeTrue();
});

test('flexible habits count the week, streak by week and measure adherence over full weeks', function () {
    $habit = habitFor(['schedule' => HabitSchedule::Weekly, 'times_per_week' => 2, 'starts_on' => '2026-11-02']);
    logDays($habit, [
        '2026-11-03', '2026-11-05',               // week of Nov 2: met
        '2026-11-10',                             // week of Nov 9: 1 of 2
        '2026-11-17', '2026-11-18', '2026-11-19', // week of Nov 16: met
        '2026-11-24', '2026-11-26',               // week of Nov 23: met
        '2026-12-01',                             // this week so far: 1
    ]);

    $stats = statsOf($habit);

    expect($stats['week'])->toBe(['done' => 1, 'target' => 2])
        ->and($stats['streak'])->toBe(2)
        ->and($stats['adherence'])->toBe(88);
});

test('adherence is missing for a brand-new habit rather than zero', function () {
    $habit = habitFor(['starts_on' => '2026-12-03']);

    expect(statsOf($habit)['adherence'])->toBeNull();

    $this->travelTo(CarbonImmutable::parse('2026-12-05 15:00:00 UTC'));
    expect(statsOf($habit)['adherence'])->toBe(0);
});

test('today shows the habits expected today with their state', function () {
    $due = habitFor(['name' => 'Stretch']);
    habitFor(['name' => 'Not today', 'schedule' => HabitSchedule::Weekdays, 'weekdays' => [1]]);
    habitFor(['name' => 'Archived'])->forceFill(['archived_at' => now()])->save();
    Habit::factory()->create(['name' => 'Someone else\'s']);
    logDays($due, ['2026-12-03']);

    $this->actingAs($this->owner)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('habits', 1)
            ->where('habits.0.name', 'Stretch')
            ->where('habits.0.today.done', true));
});

test('the weekly review counts each habit on its expected days', function () {
    $habit = habitFor(['name' => 'Read', 'schedule' => HabitSchedule::Weekdays, 'weekdays' => [1, 3, 5], 'starts_on' => '2026-11-01']);
    logDays($habit, ['2026-11-30', '2026-12-02', '2026-12-03']); // Thursday is extra

    $this->actingAs($this->owner)->get(route('reviews.weekly.edit', '2026-11-30'))
        ->assertInertia(fn (Assert $page) => $page->where('summary.habits', [['id' => $habit->id, 'name' => 'Read', 'done' => 2, 'expected' => 3]]));
});

test('archiving keeps the history and hides the habit until shown', function () {
    $habit = habitFor();
    logDays($habit, ['2026-12-02']);

    $this->actingAs($this->owner)->post(route('habits.archive', $habit));

    expect($habit->refresh()->archived_at)->not->toBeNull()
        ->and($habit->logs()->count())->toBe(1);

    $this->actingAs($this->owner)->get(route('habits.index'))->assertInertia(fn (Assert $page) => $page->has('habits', 0));
    $this->actingAs($this->owner)->get(route('habits.index', ['archived' => 1]))->assertInertia(fn (Assert $page) => $page->has('habits', 1));
});

test('habits are private to the person who owns them', function (Closure $actor) {
    $habit = habitFor();
    $user = $actor();

    $this->actingAs($user)->get(route('habits.show', $habit))->assertNotFound();
    $this->actingAs($user)->put(route('habits.logs.update', [$habit, '2026-12-02']))->assertNotFound();
    $this->actingAs($user)->post(route('habits.archive', $habit))->assertNotFound();
    $this->actingAs($user)->delete(route('habits.destroy', $habit))->assertNotFound();
})->with([
    'another household' => [fn () => Household::factory()->create()->owner],
    'a member of the same household' => [function () {
        $member = User::factory()->create();
        test()->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);

        return $member;
    }],
]);
