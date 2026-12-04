<?php

use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Identity\Models\Household;
use App\Domains\Reviews\Enums\ReviewStatus;
use App\Domains\Reviews\Models\DailyReview;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\DailyPriority;
use App\Domains\Tasks\Models\Task;

test('the owner runs a whole day in the app', function () {
    $household = Household::factory()->create();
    $owner = $household->owner;
    $today = $owner->localDate();
    FamilyMember::factory()->create(['household_id' => $household->id, 'name' => 'Ana']);
    Calendar::factory()->create(['household_id' => $household->id, 'name' => 'Family']);
    $this->actingAs($owner);

    // Capture an item and process it into a task.
    visit('/dashboard')
        ->click('@quick-capture-button')
        ->fill('raw_text', 'Call the dentist')
        ->click('@capture-save-button')
        ->assertSee('Captured to inbox.')
        ->navigate('/inbox')
        ->click('Make task')
        ->click('@create-task-from-item-button')
        ->assertSee('Your inbox is clear.');

    $dentist = Task::query()->sole();

    // Schedule an event with a family member.
    visit("/calendar/events/create?date={$today}")
        ->fill('title', 'Swim lesson')
        ->click('Ana')
        ->click('@save-event-button')
        ->assertSee('Swim lesson');

    // Morning review with three priorities.
    visit("/reviews/{$today}/morning")
        ->click('#priority-0')
        ->click('[role="option"] >> text="Call the dentist"')
        ->fill('#priority-title-1', 'Pay the water bill')
        ->fill('#priority-title-2', 'Plan the weekend')
        ->click('@save-priorities-button')
        ->assertSee('Priorities saved.')
        ->click('#mood')
        ->click('[role="option"] >> text="4"')
        ->click('@complete-review-button')
        ->assertSee('Review completed.');

    // Today shows the saved data; complete a priority there.
    visit('/dashboard')
        ->assertSee('Swim lesson')
        ->assertSee('Pay the water bill')
        ->click('[aria-label="Complete Call the dentist"]')
        ->assertSee('Completed today')
        ->assertNoJavaScriptErrors();

    // Evening review: complete, then reopen.
    visit("/reviews/{$today}/evening")
        ->fill('#answer-went_well', 'Ana loved swimming')
        ->click('@complete-review-button')
        ->assertSee('Review completed.')
        ->click('@save-draft-button')
        ->assertSee('Draft saved.');

    // The same day on a phone.
    visit('/dashboard')->on()->mobile()
        ->assertSee('Plan the weekend')
        ->assertSee('Swim lesson')
        ->assertNoJavaScriptErrors();

    $event = CalendarEvent::query()->sole();

    expect($event->familyMembers->pluck('name')->all())->toBe(['Ana'])
        ->and(DailyPriority::query()->where('local_date', $today)->count())->toBe(3)
        ->and($dentist->refresh()->status)->toBe(TaskStatus::Completed)
        ->and(DailyReview::query()->where('type', 'morning')->sole()->status)->toBe(ReviewStatus::Completed)
        ->and(DailyReview::query()->where('type', 'evening')->sole()->status)->toBe(ReviewStatus::Draft);
});
