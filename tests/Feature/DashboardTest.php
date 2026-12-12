<?php

use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Calendar\Models\Dinner;
use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Reviews\Models\DailyReview;
use App\Domains\Tasks\Actions\CompleteTask;
use App\Domains\Tasks\Models\DailyPriority;
use App\Domains\Tasks\Models\Task;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $this->actingAs(Household::factory()->create()->owner);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('today reflects the household\'s saved data and nothing else', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC')); // 09:00 in Chicago
    $household = Household::factory()->create();
    $owner = $household->owner;
    $mine = ['household_id' => $household->id];
    $calendar = Calendar::factory()->create($mine);

    $priority = Task::factory()->create([...$mine, 'title' => 'Priority', 'scheduled_on' => '2026-12-03']);
    DailyPriority::query()->create(['user_id' => $owner->id, 'local_date' => '2026-12-03', 'position' => 1, 'task_id' => $priority->id]);
    Task::factory()->create([...$mine, 'title' => 'Late', 'due_on' => '2026-12-01']);
    app(CompleteTask::class)->handle(Task::factory()->create($mine), $owner);
    CalendarEvent::factory()->create(['calendar_id' => $calendar->id, 'title' => 'Dentist', 'starts_at' => '2026-12-03 20:00:00', 'ends_at' => '2026-12-03 21:00:00']);
    CalendarEvent::factory()->create(['calendar_id' => $calendar->id, 'title' => 'Concert', 'starts_at' => '2026-12-05 01:00:00', 'ends_at' => '2026-12-05 02:00:00']);
    InboxItem::factory()->create($mine);
    DailyReview::factory()->create(['user_id' => $owner->id, 'local_date' => '2026-12-03']);
    Dinner::query()->forceCreate([...$mine, 'served_on' => '2026-12-03', 'title' => 'Tacos']);
    Dinner::query()->forceCreate([...$mine, 'served_on' => '2026-12-04', 'title' => 'Tomorrow']);

    Task::factory()->create(['title' => 'Someone else', 'due_on' => '2026-12-01']);
    CalendarEvent::factory()->create(['starts_at' => '2026-12-03 20:00:00', 'ends_at' => '2026-12-03 21:00:00']);
    Dinner::query()->forceCreate(['household_id' => Household::factory()->create()->id, 'served_on' => '2026-12-03', 'title' => 'Not ours']);

    $this->actingAs($owner)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->component('dashboard')
        ->where('period', 'morning')
        ->where('counts', ['events' => 1, 'openTasks' => 2, 'overdue' => 1, 'inbox' => 1, 'completedToday' => 1])
        ->where('priorities.0.task.title', 'Priority')
        ->where('schedule.0.title', 'Dentist')
        ->where('schedule.0.start_time', '14:00')
        ->where('dinner', ['title' => 'Tacos', 'notes' => null])
        ->where('overdueTasks.0.title', 'Late')
        ->where('upcoming.0.title', 'Concert')
        ->where('reviews.morning', 'draft'));
});

test('the emphasis follows the user\'s local time of day', function (string $utc, string $period) {
    $this->travelTo(CarbonImmutable::parse($utc));

    $this->actingAs(Household::factory()->create()->owner)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('period', $period));
})->with([
    ['2026-12-03 19:00:00 UTC', 'afternoon'],
    ['2026-12-04 02:00:00 UTC', 'evening'],
]);
