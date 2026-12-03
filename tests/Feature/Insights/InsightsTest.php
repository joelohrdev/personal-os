<?php

use App\Domains\Calendar\Actions\SaveCalendarEvent;
use App\Domains\Calendar\Data\EventDetails;
use App\Domains\Calendar\Models\Calendar;
use App\Domains\Goals\Models\LifeArea;
use App\Domains\Habits\Actions\RecordHabitCompletion;
use App\Domains\Habits\Enums\HabitSchedule;
use App\Domains\Habits\Models\Habit;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Reviews\Enums\ReviewStatus;
use App\Domains\Reviews\Enums\ReviewType;
use App\Domains\Reviews\Models\DailyReview;
use App\Domains\Reviews\Models\MonthlyReview;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC')); // Thursday 09:00 in Chicago
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->owner->forceFill(['created_at' => '2026-01-01 00:00:00'])->save();
});

/**
 * @return array<string, mixed>
 */
function insights(array $query = []): array
{
    $props = [];

    test()->actingAs(test()->owner)->get(route('insights.index', $query))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$props) {
            $props = $page->component('insights/index')->toArray()['props'];
        });

    return $props['insights'];
}

function rate(string $date, ReviewType $type, array $ratings, ReviewStatus $status = ReviewStatus::Completed): void
{
    DailyReview::factory()->create(['user_id' => test()->owner->id, 'local_date' => $date, 'type' => $type, 'status' => $status, 'mood' => null, 'energy' => null, ...$ratings]);
}

test('the last 30 days are shown by default, day by day', function () {
    $period = insights()['period'];

    expect($period)->toMatchArray(['from' => '2026-11-04', 'to' => '2026-12-03', 'days' => 30, 'grouping' => 'day']);
});

test('ratings average each day once and leave days without data empty', function () {
    rate('2026-12-01', ReviewType::Morning, ['mood' => 2, 'stress' => 4]);
    rate('2026-12-01', ReviewType::Evening, ['mood' => 4]);
    rate('2026-12-02', ReviewType::Evening, ['mood' => 5]);
    rate('2026-12-03', ReviewType::Morning, ['mood' => 1], ReviewStatus::Draft);

    $insights = insights(['from' => '2026-12-01', 'to' => '2026-12-03']);

    expect($insights['mood'])->toEqual([
        'average' => 4.0,
        'days_with_data' => 2,
        'series' => [
            ['date' => '2026-12-01', 'value' => 3.0],
            ['date' => '2026-12-02', 'value' => 5.0],
            ['date' => '2026-12-03', 'value' => null],
        ],
    ])
        ->and($insights['stress']['average'])->toEqual(4)
        ->and($insights['energy']['average'])->toBeNull()
        ->and($insights['energy']['days_with_data'])->toBe(0);
});

test('long ranges are charted by week', function () {
    $insights = insights(['from' => '2026-06-01', 'to' => '2026-12-03']);

    expect($insights['period']['grouping'])->toBe('week')
        ->and($insights['mood']['series'][0]['date'])->toBe('2026-06-01')
        ->and(end($insights['mood']['series'])['date'])->toBe('2026-11-30');
});

test('a range must run forward and stay within a year', function (array $query) {
    $this->actingAs($this->owner)->get(route('insights.index', $query))->assertSessionHasErrors('from');
})->with([
    'backwards' => [['from' => '2026-12-03', 'to' => '2026-12-01']],
    'too long' => [['from' => '2025-01-01', 'to' => '2026-12-03']],
]);

test('habit adherence counts expected days and full weeks only, up to today', function () {
    $chosen = Habit::factory()->create(['household_id' => $this->household->id, 'user_id' => $this->owner->id, 'name' => 'Run', 'schedule' => HabitSchedule::Weekdays, 'weekdays' => [1, 3, 5]]);
    $flexible = Habit::factory()->create(['household_id' => $this->household->id, 'user_id' => $this->owner->id, 'name' => 'Swim', 'schedule' => HabitSchedule::Weekly, 'times_per_week' => 2]);
    foreach (['2026-11-23', '2026-11-24', '2026-11-25', '2026-11-30', '2026-12-02'] as $date) {
        app(RecordHabitCompletion::class)->handle($chosen, $date, null);
    }
    foreach (['2026-11-23', '2026-11-24', '2026-11-25', '2026-12-01'] as $date) {
        app(RecordHabitCompletion::class)->handle($flexible, $date, null);
    }

    $habits = insights(['from' => '2026-11-23', 'to' => '2026-12-31'])['habits'];

    // Run: Nov 23, 25, 27, 30, Dec 2 expected (to today); Nov 24 is extra. Swim: only the week of Nov 23 is full.
    expect($habits['list'])->toBe([
        ['id' => $chosen->id, 'name' => 'Run', 'done' => 4, 'expected' => 5, 'percent' => 80],
        ['id' => $flexible->id, 'name' => 'Swim', 'done' => 2, 'expected' => 2, 'percent' => 100],
    ]);
});

test('task completions are counted on the local day they happened', function () {
    $task = Task::factory()->create(['household_id' => $this->household->id, 'status' => TaskStatus::Completed]);
    $task->completions()->create(['occurrence_key' => 'once', 'completed_at' => '2026-12-02 05:30:00', 'completed_by' => $this->owner->id]); // Dec 1, 23:30 local

    $tasks = insights(['from' => '2026-12-01', 'to' => '2026-12-02'])['tasks'];

    expect($tasks['completed'])->toBe(1)
        ->and($tasks['series'])->toEqual([['date' => '2026-12-01', 'value' => 1.0], ['date' => '2026-12-02', 'value' => 0.0]]);
});

test('repeating tasks finished after their due day are listed, with ones overdue now', function () {
    $bins = Task::factory()->create(['household_id' => $this->household->id, 'title' => 'Bins', 'due_on' => '2026-12-01']);
    $bins->recurrence()->create(['recurrence_rule' => 'FREQ=WEEKLY', 'mode' => 'fixed', 'timezone' => 'America/Chicago', 'starts_on' => '2026-11-03']);
    $bins->completions()->create(['occurrence_key' => '2026-11-17', 'completed_at' => '2026-11-17 18:00:00', 'completed_by' => $this->owner->id]);
    $bins->completions()->create(['occurrence_key' => '2026-11-24', 'completed_at' => '2026-11-26 18:00:00', 'completed_by' => $this->owner->id]);
    $oneOff = Task::factory()->create(['household_id' => $this->household->id, 'due_on' => '2026-11-20']);
    $oneOff->completions()->create(['occurrence_key' => 'once', 'completed_at' => '2026-11-28 18:00:00', 'completed_by' => $this->owner->id]);

    $recurring = insights()['recurring_overdue'];

    expect($recurring['list'])->toBe([['id' => $bins->id, 'title' => 'Bins', 'completed' => 2, 'late' => 1]])
        ->and($recurring['overdue_now'])->toBe([['id' => $bins->id, 'title' => 'Bins', 'due_on' => '2026-12-01']]);
});

test('scheduled time by life area splits overlaps so no minute counts twice', function () {
    $calendar = Calendar::factory()->create(['household_id' => $this->household->id, 'timezone' => 'America/Chicago']);
    $health = LifeArea::query()->forceCreate(['household_id' => $this->household->id, 'name' => 'Health', 'color' => '#16a34a']);
    $event = fn (string $start, string $end) => app(SaveCalendarEvent::class)->handle($this->household, new EventDetails(
        calendarId: $calendar->id, title: 'Block', allDay: false, startDate: '2026-12-02', endDate: '2026-12-02', startTime: $start, endTime: $end, timezone: 'America/Chicago',
    ));
    $gym = $event('09:00', '11:00');
    $event('10:00', '12:00');
    Task::factory()->create(['household_id' => $this->household->id, 'event_id' => $gym->id, 'life_area_id' => $health->id]);

    $areas = insights(['from' => '2026-12-02', 'to' => '2026-12-02'])['life_areas'];

    expect($areas)->toBe([
        'total_minutes' => 180,
        'areas' => [
            ['id' => $health->id, 'name' => 'Health', 'color' => '#16a34a', 'minutes' => 90],
            ['id' => null, 'name' => 'No life area', 'color' => null, 'minutes' => 90],
        ],
    ]);
});

test('turned-off metrics are neither computed nor shown', function () {
    $this->actingAs($this->owner)->put(route('insights.metrics'), ['hidden' => ['stress', 'life_areas']])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->put(route('insights.metrics'), ['hidden' => ['score']])->assertSessionHasErrors('hidden.0');

    $insights = insights();

    expect($insights)->not->toHaveKeys(['stress', 'life_areas'])
        ->and($insights)->toHaveKeys(['mood', 'energy', 'sleep', 'habits', 'tasks', 'recurring_overdue']);
});

test('stress is recorded with a daily review', function () {
    $this->actingAs($this->owner)
        ->put(route('reviews.update', ['date' => '2026-12-03', 'type' => 'evening']), ['status' => 'completed', 'stress' => 3])
        ->assertSessionHasNoErrors();

    expect(DailyReview::query()->sole()->stress)->toBe(3);
});

test('the monthly review opens on last month during the first week, and on the first of a month', function () {
    $this->actingAs($this->owner)->get(route('reviews.monthly'))->assertRedirect(route('reviews.monthly.edit', '2026-11-01'));
    $this->actingAs($this->owner)->get(route('reviews.monthly.edit', '2026-11-17'))->assertRedirect(route('reviews.monthly.edit', '2026-11-01'));
    $this->actingAs($this->owner)->get(route('reviews.monthly.edit', '2026-02-30'))->assertNotFound();
    $this->actingAs($this->owner)->put(route('reviews.monthly.update', '2026-11-17'), ['status' => 'draft'])->assertNotFound();
});

test('the monthly review summarizes the month and can freeze it', function () {
    rate('2026-11-10', ReviewType::Evening, ['mood' => 4]);

    $this->actingAs($this->owner)->get(route('reviews.monthly.edit', '2026-11-01'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('reviews/monthly')
            ->where('summary.period.from', '2026-11-01')
            ->where('summary.period.to', '2026-11-30')
            ->where('summary.mood.average', 4)
            ->where('isSnapshot', false));

    $this->actingAs($this->owner)
        ->put(route('reviews.monthly.update', '2026-11-01'), ['status' => 'completed', 'save_snapshot' => '1', 'answers' => ['highlights' => ' Thanksgiving ', 'unknown' => 'x']])
        ->assertSessionHasNoErrors();
    rate('2026-11-11', ReviewType::Evening, ['mood' => 1]);

    $review = MonthlyReview::query()->sole();
    expect($review->answers)->toBe(['highlights' => 'Thanksgiving'])
        ->and($review->completed_at)->not->toBeNull();

    $this->actingAs($this->owner)->get(route('reviews.monthly.edit', '2026-11-01'))
        ->assertInertia(fn (Assert $page) => $page->where('isSnapshot', true)->where('summary.mood.average', 4));
});

test('insights and monthly reviews only show your own records', function () {
    $member = User::factory()->create(['created_at' => '2026-01-01 00:00:00']);
    $this->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);
    rate('2026-12-01', ReviewType::Evening, ['mood' => 5]);
    MonthlyReview::factory()->create(['user_id' => $this->owner->id, 'month_start' => '2026-11-01'])->forceFill(['answers' => ['highlights' => 'Secret']])->save();

    $this->actingAs($member)->get(route('insights.index'))
        ->assertInertia(fn (Assert $page) => $page->where('insights.mood.average', null));
    $this->actingAs($member)->get(route('reviews.monthly.edit', '2026-11-01'))
        ->assertInertia(fn (Assert $page) => $page->where('review', null));
});
