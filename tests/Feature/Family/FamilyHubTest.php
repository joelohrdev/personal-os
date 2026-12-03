<?php

use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Family\Enums\GiftStatus;
use App\Domains\Family\Models\FamilyContact;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Family\Models\GiftIdea;
use App\Domains\Family\Models\ImportantDate;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Enums\RecurrenceMode;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC')); // 09:00 in Chicago
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->member = FamilyMember::factory()->create(['household_id' => $this->household->id, 'name' => 'Alex', 'birthday' => '2018-12-20']);
});

test('the overview lists birthdays and important dates in the next 60 days with ages', function () {
    FamilyMember::factory()->create(['household_id' => $this->household->id, 'name' => 'Sam', 'birthday' => '1990-06-01']);
    ImportantDate::query()->forceCreate(['household_id' => $this->household->id, 'family_member_id' => null, 'title' => 'Anniversary', 'month' => 1, 'day' => 10, 'year' => 2015]);

    $this->actingAs($this->owner)
        ->get(route('family.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('upcomingDates', 2)
            ->where('upcomingDates.0.date', '2026-12-20')
            ->where('upcomingDates.0.years', 8)
            ->where('upcomingDates.1.date', '2027-01-10')
            ->where('upcomingDates.1.years', 12));
});

test('a leap-day birthday is observed on 28 February in other years', function () {
    $this->travelTo(CarbonImmutable::parse('2027-02-01 15:00:00 UTC'));
    $this->member->update(['birthday' => '2020-02-29']);

    $this->actingAs($this->owner)
        ->get(route('family.index'))
        ->assertInertia(fn (Assert $page) => $page->where('upcomingDates.0.date', '2027-02-28'));
});

test('the overview shows each person\'s next event, open tasks and assigned chores', function () {
    $calendar = Calendar::factory()->create(['household_id' => $this->household->id]);
    $event = CalendarEvent::factory()->create(['calendar_id' => $calendar->id, 'household_id' => $this->household->id, 'title' => 'Soccer', 'starts_at' => '2026-12-05 00:00:00', 'ends_at' => '2026-12-05 01:00:00', 'local_start_date' => '2026-12-04', 'local_end_date' => '2026-12-04']);
    $event->familyMembers()->attach($this->member);
    $chore = Task::factory()->create(['household_id' => $this->household->id, 'assignee_family_member_id' => $this->member->id, 'title' => 'Take out trash', 'due_on' => '2026-12-04']);
    $chore->recurrence()->create(['recurrence_rule' => 'FREQ=WEEKLY', 'mode' => RecurrenceMode::Fixed, 'timezone' => 'America/Chicago', 'starts_on' => '2026-12-04']);
    Task::factory()->create(['household_id' => $this->household->id, 'title' => 'Unassigned', 'due_on' => '2026-12-04'])
        ->recurrence()->create(['recurrence_rule' => 'FREQ=WEEKLY', 'mode' => RecurrenceMode::Fixed, 'timezone' => 'America/Chicago', 'starts_on' => '2026-12-04']);

    $this->actingAs($this->owner)
        ->get(route('family.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('members.0.next_event.title', 'Soccer')
            ->where('members.0.open_tasks_count', 1)
            ->has('chores', 1)
            ->where('chores.0.id', $chore->id));
});

test('emergency contacts are shared on the overview and stay in the household', function () {
    $this->actingAs($this->owner)
        ->post(route('family.contacts.store'), ['name' => 'Dr. Lee', 'relationship' => 'Pediatrician', 'phone' => '555-0100', 'is_emergency' => '1', 'family_member_id' => $this->member->id])
        ->assertSessionHasNoErrors();
    FamilyContact::query()->forceCreate(['household_id' => Household::factory()->create()->id, 'name' => 'Elsewhere', 'is_emergency' => true]);

    expect(FamilyContact::query()->where('name', 'Dr. Lee')->sole()->household_id)->toBe($this->household->id);

    $this->actingAs($this->owner)
        ->get(route('family.index'))
        ->assertInertia(fn (Assert $page) => $page->has('emergencyContacts', 1)->where('emergencyContacts.0.family_member.name', 'Alex'));
});

test('family records reject another household\'s people and missing details', function (string $route, array $payload, string $field) {
    $payload['family_member_id'] ??= FamilyMember::factory()->create()->id;

    $this->actingAs($this->owner)->post(route($route), $payload)->assertSessionHasErrors($field);
})->with([
    'contact for a stranger' => ['family.contacts.store', ['name' => 'Dr. Lee', 'phone' => '555-0100'], 'family_member_id'],
    'contact without a way to reach them' => ['family.contacts.store', ['name' => 'Dr. Lee', 'family_member_id' => null], 'phone'],
    'gift for a stranger' => ['family.gifts.store', ['idea' => 'Kite'], 'family_member_id'],
    'date without a day' => ['family.dates.store', ['title' => 'Anniversary', 'family_member_id' => null], 'date'],
]);

test('household members can view the hub but only the owner can change it', function () {
    $reader = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $reader->id, 'role' => HouseholdRole::Member]);
    $gift = GiftIdea::query()->forceCreate(['household_id' => $this->household->id, 'family_member_id' => $this->member->id, 'idea' => 'Kite', 'status' => 'idea']);

    $this->actingAs($reader)->get(route('family.show', $this->member))->assertOk();
    $this->actingAs($reader)->post(route('family.gifts.store'), ['idea' => 'Book', 'family_member_id' => $this->member->id])->assertForbidden();
    $this->actingAs($reader)->patch(route('family.gifts.update', $gift), ['status' => 'bought'])->assertForbidden();
    $this->actingAs($reader)->post(route('family.check-ins.store', $this->member), ['every_days' => 7])->assertForbidden();
});

test('another household\'s records are not found', function (string $method, string $route) {
    $stranger = FamilyMember::factory()->create();
    $records = [
        'family.contacts.destroy' => FamilyContact::query()->forceCreate(['household_id' => $stranger->household_id, 'name' => 'Dr. Lee']),
        'family.dates.destroy' => ImportantDate::query()->forceCreate(['household_id' => $stranger->household_id, 'title' => 'Day', 'month' => 1, 'day' => 1]),
        'family.gifts.update' => $gift = GiftIdea::query()->forceCreate(['household_id' => $stranger->household_id, 'family_member_id' => $stranger->id, 'idea' => 'Kite', 'status' => 'idea']),
        'family.gifts.destroy' => $gift,
        'family.check-ins.store' => $stranger,
    ];

    $this->actingAs($this->owner)->{$method}(route($route, $records[$route]), ['status' => 'bought', 'every_days' => 7])->assertNotFound();
})->with([
    ['delete', 'family.contacts.destroy'],
    ['delete', 'family.dates.destroy'],
    ['patch', 'family.gifts.update'],
    ['delete', 'family.gifts.destroy'],
    ['post', 'family.check-ins.store'],
]);

test('an important date keeps its year only when years are counted', function (string $yearKnown, ?int $year) {
    $this->actingAs($this->owner)
        ->post(route('family.dates.store'), ['title' => 'Adoption day', 'date' => '2019-07-04', 'year_known' => $yearKnown, 'family_member_id' => $this->member->id])
        ->assertSessionHasNoErrors();

    $date = ImportantDate::query()->sole();

    expect([$date->month, $date->day, $date->year])->toBe([7, 4, $year]);
})->with([
    'counted' => ['1', 2019],
    'not counted' => ['0', null],
]);

test('gift ideas move from idea to bought to given', function () {
    $this->actingAs($this->owner)
        ->post(route('family.gifts.store'), ['idea' => 'Kite', 'occasion' => 'Birthday', 'url' => 'https://example.com/kite', 'family_member_id' => $this->member->id])
        ->assertSessionHasNoErrors();

    $gift = GiftIdea::query()->sole();
    expect($gift->status)->toBe(GiftStatus::Idea);

    $this->actingAs($this->owner)->patch(route('family.gifts.update', $gift), ['status' => 'given']);

    expect($gift->refresh()->status)->toBe(GiftStatus::Given);
});

test('a check-in is a task that comes back the set number of days after each completion', function () {
    $this->actingAs($this->owner)
        ->post(route('family.check-ins.store', $this->member), ['every_days' => 14])
        ->assertSessionHasNoErrors();

    $task = Task::query()->sole();

    expect($task->title)->toBe('Check in with Alex')
        ->and($task->assignee_family_member_id)->toBe($this->member->id)
        ->and($task->due_on?->toDateString())->toBe('2026-12-17')
        ->and($task->recurrence?->mode)->toBe(RecurrenceMode::AfterCompletion);

    $this->travelTo(CarbonImmutable::parse('2026-12-10 15:00:00 UTC'));
    $this->actingAs($this->owner)->post(route('tasks.complete', $task), ['occurrence' => '2026-12-17']);

    expect($task->refresh()->due_on?->toDateString())->toBe('2026-12-24');

    $this->actingAs($this->owner)
        ->get(route('family.show', $this->member))
        ->assertInertia(fn (Assert $page) => $page->where('checkIn.id', $task->id));
});

test('a person\'s timeline combines their events, completed tasks and dates in order', function () {
    $calendar = Calendar::factory()->create(['household_id' => $this->household->id]);
    $event = CalendarEvent::factory()->create(['calendar_id' => $calendar->id, 'household_id' => $this->household->id, 'title' => 'Dentist', 'category' => EventCategory::Appointment, 'starts_at' => '2026-12-08 16:00:00', 'ends_at' => '2026-12-08 17:00:00', 'local_start_date' => '2026-12-08', 'local_end_date' => '2026-12-08']);
    $event->familyMembers()->attach($this->member);
    $other = CalendarEvent::factory()->create(['calendar_id' => $calendar->id, 'household_id' => $this->household->id, 'title' => 'Not theirs', 'starts_at' => '2026-12-09 16:00:00', 'ends_at' => '2026-12-09 17:00:00', 'local_start_date' => '2026-12-09', 'local_end_date' => '2026-12-09']);
    $task = Task::factory()->create(['household_id' => $this->household->id, 'assignee_family_member_id' => $this->member->id, 'title' => 'Pack lunch']);
    $task->completions()->create(['occurrence_key' => 'once', 'completed_at' => '2026-12-01 14:00:00', 'completed_by' => $this->owner->id]);

    $this->actingAs($this->owner)
        ->get(route('family.show', $this->member))
        ->assertInertia(fn (Assert $page) => $page
            ->where('timeline.0.kind', 'completed')
            ->where('timeline.0.date', '2026-12-01')
            ->where('timeline.1.title', 'Dentist')
            ->where('timeline.1.category', 'appointment')
            ->where('timeline.2.kind', 'birthday')
            ->has('timeline', 3));

    expect($other->familyMembers()->count())->toBe(0);
});

test('events can be given a category', function () {
    $calendar = Calendar::factory()->create(['household_id' => $this->household->id]);

    $this->actingAs($this->owner)
        ->post(route('calendar.events.store'), ['title' => 'Practice', 'calendar_id' => $calendar->id, 'all_day' => '1', 'start_date' => '2026-12-10', 'end_date' => '2026-12-10', 'timezone' => 'America/Chicago', 'category' => 'activity'])
        ->assertSessionHasNoErrors();

    expect(CalendarEvent::query()->sole()->category)->toBe(EventCategory::Activity);
});
