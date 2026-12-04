<?php

use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Models\Task;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->calendar = Calendar::factory()->create(['household_id' => $this->household->id]);
});

function weeklySwim(array $overrides = []): array
{
    return [
        'title' => 'Swim',
        'calendar_id' => test()->calendar->id,
        'all_day' => '0',
        'start_date' => '2027-03-06',
        'start_time' => '18:00',
        'end_date' => '2027-03-06',
        'end_time' => '19:00',
        'timezone' => 'America/Chicago',
        'repeat' => 'WEEKLY',
        'repeat_interval' => 1,
        ...$overrides,
    ];
}

function entriesBetween(string $from, string $to): array
{
    $entries = [];

    test()->actingAs(test()->owner)
        ->get(route('calendar.index', ['view' => 'agenda', 'date' => $from]))
        ->assertInertia(function (Assert $page) use (&$entries, $to) {
            $entries = collect($page->toArray()['props']['entries'])->where('kind', 'event')->where('start_date', '<=', $to)->values()->all();
        });

    return $entries;
}

test('a weekly series keeps its local time across a daylight-saving change', function () {
    $this->actingAs($this->owner)->post(route('calendar.events.store'), weeklySwim(['repeat_count' => 3]))->assertSessionHasNoErrors();

    $entries = entriesBetween('2027-03-01', '2027-03-31');

    expect(array_column($entries, 'start_date'))->toBe(['2027-03-06', '2027-03-13', '2027-03-20'])
        ->and(array_unique(array_column($entries, 'start_time')))->toBe(['18:00'])
        ->and($entries[1]['starts_at'])->toBe('2027-03-14T00:00:00+00:00')
        ->and($entries[2]['starts_at'])->toBe('2027-03-20T23:00:00+00:00')
        ->and(CalendarEvent::query()->sole()->recurrence_until?->toDateString())->toBe('2027-03-20');
});

test('one occurrence can be changed or skipped without touching the series', function () {
    $this->actingAs($this->owner)->post(route('calendar.events.store'), weeklySwim());
    $event = CalendarEvent::query()->sole();

    $this->actingAs($this->owner)
        ->patch(route('calendar.events.update', $event), weeklySwim(['scope' => 'this', 'occurrence' => '2027-03-13', 'start_date' => '2027-03-13', 'end_date' => '2027-03-13', 'title' => 'Swim gala', 'start_time' => '17:00']))
        ->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->delete(route('calendar.events.occurrences.destroy', [$event, '2027-03-20']));

    $entries = entriesBetween('2027-03-06', '2027-03-27');

    expect(array_map(fn (array $entry) => [$entry['start_date'], $entry['title'], $entry['start_time'], $entry['end_time']], $entries))->toBe([
        ['2027-03-06', 'Swim', '18:00', '19:00'],
        ['2027-03-13', 'Swim gala', '17:00', '19:00'],
        ['2027-03-27', 'Swim', '18:00', '19:00'],
    ]);
});

test('an occurrence cannot be moved to another day', function () {
    $this->actingAs($this->owner)->post(route('calendar.events.store'), weeklySwim());

    $this->actingAs($this->owner)
        ->patch(route('calendar.events.update', CalendarEvent::query()->sole()), weeklySwim(['scope' => 'this', 'occurrence' => '2027-03-13', 'start_date' => '2027-03-14', 'end_date' => '2027-03-14']))
        ->assertSessionHasErrors('start_date');
});

test('dates outside the series are not occurrences', function () {
    $this->actingAs($this->owner)->post(route('calendar.events.store'), weeklySwim());

    $this->actingAs($this->owner)
        ->get(route('calendar.events.show', [CalendarEvent::query()->sole(), 'occurrence' => '2027-03-07']))
        ->assertNotFound();
});

test('overlapping events are allowed with a warning', function () {
    CalendarEvent::factory()->create(['calendar_id' => $this->calendar->id, 'title' => 'Dentist', 'starts_at' => '2027-03-07 00:30:00', 'ends_at' => '2027-03-07 01:30:00']);

    $this->actingAs($this->owner)
        ->post(route('calendar.events.store'), weeklySwim(['repeat' => null]))
        ->assertInertiaFlash('toast.type', 'warning');

    expect(CalendarEvent::query()->count())->toBe(2);
});

test('time can be blocked for a task', function () {
    $task = Task::factory()->create(['household_id' => $this->household->id, 'title' => 'Write report']);

    $this->actingAs($this->owner)
        ->post(route('tasks.time-block', $task), ['calendar_id' => $this->calendar->id, 'date' => '2027-03-08', 'start_time' => '09:00', 'end_time' => '11:00'])
        ->assertSessionHasNoErrors();

    $event = CalendarEvent::query()->sole();

    expect($event->title)->toBe('Write report')
        ->and($task->refresh()->getAttribute('event_id'))->toBe($event->id)
        ->and($task->scheduled_on?->toDateString())->toBe('2027-03-08');
});
