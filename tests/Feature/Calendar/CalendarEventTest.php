<?php

use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Family\Models\ImportantDate;
use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Models\Task;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->calendar = Calendar::factory()->create(['household_id' => $this->household->id]);
});

function eventPayload(Calendar $calendar, array $overrides = []): array
{
    return [
        'title' => 'Recital',
        'calendar_id' => $calendar->id,
        'all_day' => '0',
        'start_date' => '2027-03-13',
        'start_time' => '18:00',
        'end_date' => '2027-03-13',
        'end_time' => '19:00',
        'timezone' => 'America/Chicago',
        ...$overrides,
    ];
}

test('timed events are stored in UTC on both sides of a daylight-saving change', function (string $date, string $expected) {
    $member = FamilyMember::factory()->create(['household_id' => $this->household->id]);

    $this->actingAs($this->owner)
        ->post(route('calendar.events.store'), eventPayload($this->calendar, ['start_date' => $date, 'end_date' => $date, 'family_member_ids' => [$member->id]]))
        ->assertSessionHasNoErrors();

    $event = CalendarEvent::query()->sole();

    expect($event->starts_at?->format('Y-m-d H:i'))->toBe($expected)
        ->and($event->familyMembers()->pluck('family_members.id')->all())->toBe([$member->id]);
})->with([
    'standard time' => ['2027-03-13', '2027-03-14 00:00'],
    'daylight time' => ['2027-03-14', '2027-03-14 23:00'],
]);

test('all-day events keep their local dates and have no instants', function () {
    $this->actingAs($this->owner)
        ->post(route('calendar.events.store'), eventPayload($this->calendar, ['all_day' => '1', 'start_date' => '2026-12-24', 'end_date' => '2026-12-25']))
        ->assertSessionHasNoErrors();

    $event = CalendarEvent::query()->sole();

    expect($event->starts_at)->toBeNull()
        ->and($event->local_start_date->toDateString())->toBe('2026-12-24')
        ->and($event->local_end_date->toDateString())->toBe('2026-12-25');
});

test('an event can have its own colour, and without one it takes its calendar\'s', function () {
    $this->calendar->update(['color' => '#2563eb']);
    $colorOnCalendar = fn (string $expected) => fn (Assert $page) => $page->where('entries.0.color', $expected);

    $this->actingAs($this->owner)
        ->post(route('calendar.events.store'), eventPayload($this->calendar, ['color' => '#DB2777']))
        ->assertSessionHasNoErrors();
    $event = CalendarEvent::query()->sole();

    $this->get(route('calendar.index', ['view' => 'day', 'date' => '2027-03-13']))->assertInertia($colorOnCalendar('#db2777'));

    $this->patch(route('calendar.events.update', $event), eventPayload($this->calendar, ['color' => '']))->assertSessionHasNoErrors();

    expect($event->fresh()->color)->toBeNull();
    $this->get(route('calendar.index', ['view' => 'day', 'date' => '2027-03-13']))->assertInertia($colorOnCalendar('#2563eb'));

    $this->post(route('calendar.events.store'), eventPayload($this->calendar, ['color' => 'pink']))->assertSessionHasErrors('color');
});

test('calendar entries carry the event\'s notes for its details dialog', function () {
    $this->actingAs($this->owner)
        ->post(route('calendar.events.store'), eventPayload($this->calendar, ['notes' => "Bring the music\nand the stand"]))
        ->assertSessionHasNoErrors();

    $this->get(route('calendar.index', ['view' => 'day', 'date' => '2027-03-13']))
        ->assertInertia(fn (Assert $page) => $page->where('entries.0.notes', "Bring the music\nand the stand"));
});

test('an event cannot end before it starts', function (array $overrides, string $field) {
    $this->actingAs($this->owner)
        ->post(route('calendar.events.store'), eventPayload($this->calendar, $overrides))
        ->assertSessionHasErrors($field);
})->with([
    'date' => [['end_date' => '2027-03-12'], 'end_date'],
    'time' => [['end_time' => '17:00'], 'end_time'],
]);

test('another household\'s calendar and people cannot be used', function (string $field, Closure $value) {
    $this->actingAs($this->owner)
        ->post(route('calendar.events.store'), eventPayload($this->calendar, [$field => $value()]))
        ->assertSessionHasErrors();

    expect(CalendarEvent::query()->count())->toBe(0);
})->with([
    'calendar' => ['calendar_id', fn () => Calendar::factory()->create()->id],
    'person' => ['family_member_ids', fn () => [FamilyMember::factory()->create()->id]],
]);

test('another household\'s event is not found', function (string $method, string $route) {
    $event = CalendarEvent::factory()->create();

    $this->actingAs($this->owner)
        ->{$method}(route($route, $event), eventPayload($this->calendar))
        ->assertNotFound();

    expect($event->fresh()?->title)->toBe($event->title);
})->with([
    ['get', 'calendar.events.show'],
    ['patch', 'calendar.events.update'],
    ['delete', 'calendar.events.destroy'],
]);

test('another household\'s event cannot be linked to a task', function () {
    $this->actingAs($this->owner)
        ->post(route('tasks.store'), ['title' => 'Prep', 'event_id' => CalendarEvent::factory()->create()->id])
        ->assertSessionHasErrors('event_id');
});

test('entries appear on the viewer\'s local day', function () {
    $this->owner->update(['timezone' => 'Europe/London']);
    $mine = ['calendar_id' => $this->calendar->id];
    CalendarEvent::factory()->create([...$mine, 'title' => 'late call', 'starts_at' => '2026-12-11 00:30:00', 'ends_at' => '2026-12-11 01:00:00']);
    CalendarEvent::factory()->allDay('2026-12-10')->create([...$mine, 'title' => 'holiday']);
    CalendarEvent::factory()->create([...$mine, 'title' => 'ends at midnight', 'starts_at' => '2026-12-10 23:00:00', 'ends_at' => '2026-12-11 00:00:00']);
    CalendarEvent::factory()->create(['title' => 'someone else', 'starts_at' => '2026-12-11 10:00:00', 'ends_at' => '2026-12-11 11:00:00']);
    Task::factory()->create(['household_id' => $this->household->id, 'title' => 'deadline', 'due_on' => '2026-12-11']);

    $this->actingAs($this->owner)
        ->get(route('calendar.index', ['view' => 'day', 'date' => '2026-12-11']))
        ->assertInertia(fn (Assert $page) => $page->where('entries', fn ($entries) => collect($entries)->pluck('title')->all() === ['deadline', 'late call']));
});

test('events can be filtered by person', function () {
    $member = FamilyMember::factory()->create(['household_id' => $this->household->id]);
    CalendarEvent::factory()->create(['calendar_id' => $this->calendar->id, 'title' => 'theirs'])->familyMembers()->attach($member);
    CalendarEvent::factory()->create(['calendar_id' => $this->calendar->id, 'title' => 'unassigned']);

    $this->actingAs($this->owner)
        ->get(route('calendar.index', ['view' => 'day', 'date' => '2026-12-10', 'member' => $member->id]))
        ->assertInertia(fn (Assert $page) => $page->has('entries', 1)->where('entries.0.title', 'theirs'));
});

test('birthdays and yearly dates show on the calendar with their age, but not when one calendar is picked', function () {
    $maya = FamilyMember::factory()->create(['household_id' => $this->household->id, 'name' => 'Maya', 'birthday' => '2018-12-14']);
    FamilyMember::factory()->create(['household_id' => $this->household->id, 'name' => 'Later', 'birthday' => '2000-01-20']);
    FamilyMember::factory()->create(['name' => 'Stranger', 'birthday' => '1990-12-14']);
    ImportantDate::query()->forceCreate(['household_id' => $this->household->id, 'family_member_id' => null, 'title' => 'Anniversary', 'month' => 12, 'day' => 16, 'year' => 2015]);

    $this->actingAs($this->owner)
        ->get(route('calendar.index', ['view' => 'week', 'date' => '2026-12-14']))
        ->assertInertia(fn (Assert $page) => $page->where('entries', fn ($entries) => collect($entries)->map(fn ($entry) => [$entry['kind'], $entry['title'], $entry['start_date'], $entry['id']])->all() === [
            ['birthday', 'Maya’s birthday (8)', '2026-12-14', $maya->id],
            ['date', 'Anniversary', '2026-12-16', 0],
        ]));

    $this->actingAs($this->owner)
        ->get(route('calendar.index', ['view' => 'week', 'date' => '2026-12-14', 'calendar' => $this->calendar->id]))
        ->assertInertia(fn (Assert $page) => $page->where('entries', []));
});

test('US holidays show on the calendar on the day they fall, but not when one calendar is picked', function () {
    $holidays = fn (string $date) => fn (Assert $page) => $page->where('entries', fn ($entries) => collect($entries)
        ->where('kind', 'holiday')->map(fn ($entry) => [$entry['category'], $entry['start_date']])->values()->all() === match ($date) {
            '2026-11-23' => [['thanksgiving', '2026-11-26']],
            '2027-03-29' => [['easter', '2027-03-28']],
            '2026-12-21' => [['christmas-eve', '2026-12-24'], ['christmas', '2026-12-25']],
        });

    foreach (['2026-11-23', '2027-03-29', '2026-12-21'] as $date) {
        $this->actingAs($this->owner)
            ->get(route('calendar.index', ['view' => 'week', 'date' => $date]))
            ->assertInertia($holidays($date));
    }

    $this->actingAs($this->owner)
        ->get(route('calendar.index', ['view' => 'week', 'date' => '2026-11-23', 'calendar' => $this->calendar->id]))
        ->assertInertia(fn (Assert $page) => $page->where('entries', []));
});

test('a calendar with events cannot be deleted', function () {
    CalendarEvent::factory()->create(['calendar_id' => $this->calendar->id]);

    $this->actingAs($this->owner)
        ->delete(route('calendars.destroy', $this->calendar))
        ->assertSessionHasErrors('calendar');

    expect($this->calendar->fresh())->not->toBeNull();
});
