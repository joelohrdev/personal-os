<?php

use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Identity\Models\Household;

test('the owner can add a calendar and schedule an event', function () {
    $this->actingAs(Household::factory()->create()->owner);

    visit('/calendars')
        ->click('@open-add-calendar')
        ->fill('name', 'Family')
        ->click('@add-calendar-button')
        ->assertSee('Calendar added.')
        ->navigate('/calendar/events/create?date=2026-12-18')
        ->fill('title', 'School concert')
        ->click('@save-event-button')
        ->assertPathIs('/calendar')
        ->assertSee('School concert')
        ->assertNoJavaScriptErrors();

    expect(CalendarEvent::query()->sole()->calendar->is(Calendar::query()->sole()))->toBeTrue();
});
