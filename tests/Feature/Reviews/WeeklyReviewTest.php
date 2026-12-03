<?php

use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Reviews\Enums\ReviewStatus;
use App\Domains\Reviews\Enums\ReviewType;
use App\Domains\Reviews\Models\DailyReview;
use App\Domains\Reviews\Models\WeeklyReview;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\DailyPriority;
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

function weeklyTask(array $attributes = []): Task
{
    return Task::factory()->create(['household_id' => test()->household->id, ...$attributes]);
}

test('the weekly review opens on the Monday of the current week', function () {
    $this->actingAs($this->owner)->get(route('reviews.weekly'))->assertRedirect(route('reviews.weekly.edit', '2026-11-30'));
    $this->actingAs($this->owner)->get(route('reviews.weekly.edit', '2026-12-05'))->assertRedirect(route('reviews.weekly.edit', '2026-11-30'));
    $this->actingAs($this->owner)->get(route('reviews.weekly.edit', '2026-02-30'))->assertNotFound();
});

test('the summary matches the week\'s records in the user\'s time zone', function () {
    $done = weeklyTask(['title' => 'Book dentist', 'created_at' => '2026-12-01 15:00:00']);
    $done->completions()->create(['occurrence_key' => 'once', 'completed_at' => '2026-12-07 05:30:00', 'completed_by' => $this->owner->id]); // Sunday 23:30 local
    $done->completions()->create(['occurrence_key' => 'before', 'completed_at' => '2026-11-30 05:30:00', 'completed_by' => $this->owner->id]); // previous Sunday
    $done->update(['status' => TaskStatus::Completed]);
    weeklyTask(['title' => 'Old', 'created_at' => '2026-11-20 15:00:00']);
    $overdue = weeklyTask(['title' => 'Renew passport', 'due_on' => '2026-12-01', 'created_at' => '2026-11-20 15:00:00']);
    $waiting = weeklyTask(['title' => 'Quote from plumber', 'status' => TaskStatus::Waiting, 'created_at' => '2026-11-20 15:00:00']);
    $nextWeek = weeklyTask(['title' => 'School forms', 'scheduled_on' => '2026-12-09', 'created_at' => '2026-11-20 15:00:00']);
    InboxItem::factory()->create(['household_id' => $this->household->id, 'created_at' => '2026-12-02 15:00:00']);
    InboxItem::factory()->create(['household_id' => $this->household->id, 'created_at' => '2026-11-25 15:00:00', 'processed_at' => '2026-11-26 15:00:00']);
    DailyPriority::query()->forceCreate(['user_id' => $this->owner->id, 'local_date' => '2026-12-01', 'position' => 1, 'task_id' => $done->id]);
    DailyPriority::query()->forceCreate(['user_id' => $this->owner->id, 'local_date' => '2026-12-01', 'position' => 2, 'task_id' => $overdue->id]);
    DailyReview::factory()->create(['user_id' => $this->owner->id, 'local_date' => '2026-12-01', 'type' => ReviewType::Morning, 'status' => ReviewStatus::Completed, 'mood' => 4, 'energy' => null]);
    DailyReview::factory()->create(['user_id' => $this->owner->id, 'local_date' => '2026-12-02', 'type' => ReviewType::Evening, 'status' => ReviewStatus::Completed, 'mood' => 3, 'energy' => null]);
    DailyReview::factory()->create(['user_id' => $this->owner->id, 'local_date' => '2026-12-03', 'type' => ReviewType::Morning, 'mood' => 1]);

    $this->actingAs($this->owner)
        ->get(route('reviews.weekly.edit', '2026-11-30'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('reviews/weekly')
            ->where('isSnapshot', false)
            ->where('summary.period.next_from', '2026-12-07')
            ->where('summary.period.tracked_days', 7)
            ->where('summary.tasks.completed', 1)
            ->where('summary.tasks.completed_list.0.date', '2026-12-06')
            ->where('summary.tasks.added', 1)
            ->where('summary.tasks.overdue.0.id', $overdue->id)
            ->has('summary.tasks.overdue', 1)
            ->where('summary.tasks.waiting.0.id', $waiting->id)
            ->where('summary.tasks.next_week.0.id', $nextWeek->id)
            ->where('summary.inbox.captured', 1)
            ->where('summary.inbox.unprocessed', 1)
            ->where('summary.priorities.set', 2)
            ->where('summary.priorities.completed', 1)
            ->where('summary.reviews.morning', 1)
            ->where('summary.reviews.evening', 1)
            ->where('summary.reviews.mood', 3.5)
            ->where('summary.reviews.energy', null)
            ->where('summary.projects', null));
});

test('a quiet week reads as zero activity while missing ratings and days before sign-up read as no data', function (string $joined, int $trackedDays) {
    $this->owner->forceFill(['created_at' => $joined])->save();

    $this->actingAs($this->owner)
        ->get(route('reviews.weekly.edit', '2026-11-30'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.period.tracked_days', $trackedDays)
            ->where('summary.tasks.completed', 0)
            ->where('summary.priorities.set', 0)
            ->where('summary.reviews.mood', null));
})->with([
    'whole week' => ['2026-01-01 00:00:00', 7],
    'joined on Thursday' => ['2026-12-03 15:00:00', 4],
    'joined later' => ['2026-12-20 15:00:00', 0],
]);

test('saving keeps answers and priorities and schedules chosen tasks', function () {
    $first = weeklyTask(['title' => 'Plan birthday']);
    $second = weeklyTask(['title' => 'Call insurer']);

    $this->actingAs($this->owner)
        ->put(route('reviews.weekly.update', '2026-11-30'), [
            'status' => 'completed',
            'answers' => ['wins' => ' Finished the shed ', 'unknown' => 'ignored', 'focus' => ''],
            'priorities' => [
                ['task_id' => $first->id, 'scheduled_on' => '2026-12-08'],
                ['task_id' => $second->id, 'scheduled_on' => ''],
            ],
        ])
        ->assertSessionHasNoErrors();

    $review = WeeklyReview::query()->sole();

    expect($review->answers)->toBe(['wins' => 'Finished the shed'])
        ->and($review->priorities)->toBe([$first->id, $second->id])
        ->and($review->completed_at)->not->toBeNull()
        ->and($review->summary)->toBeNull()
        ->and($first->refresh()->scheduled_on?->toDateString())->toBe('2026-12-08')
        ->and($second->refresh()->scheduled_on)->toBeNull();
});

test('a snapshot freezes the summary as it was when saved', function () {
    $task = weeklyTask();

    $this->actingAs($this->owner)
        ->put(route('reviews.weekly.update', '2026-11-30'), ['status' => 'draft', 'save_snapshot' => '1'])
        ->assertSessionHasNoErrors();

    $task->completions()->create(['occurrence_key' => 'once', 'completed_at' => '2026-12-03 16:00:00', 'completed_by' => $this->owner->id]);

    $this->actingAs($this->owner)
        ->get(route('reviews.weekly.edit', '2026-11-30'))
        ->assertInertia(fn (Assert $page) => $page->where('isSnapshot', true)->where('summary.tasks.completed', 0));
});

test('priorities must be the household\'s tasks and at most five', function (Closure $priorities) {
    $this->actingAs($this->owner)
        ->put(route('reviews.weekly.update', '2026-11-30'), ['status' => 'draft', 'priorities' => $priorities()])
        ->assertSessionHasErrors();

    expect(WeeklyReview::query()->count())->toBe(0);
})->with([
    'another household\'s task' => [fn () => [['task_id' => Task::factory()->create()->id]]],
    'six priorities' => [fn () => collect(range(1, 6))->map(fn () => ['task_id' => weeklyTask()->id])->all()],
]);

test('weekly reviews are private to their author and only the owner can schedule from them', function () {
    WeeklyReview::factory()->create(['user_id' => $this->owner->id, 'week_start' => '2026-11-30'])
        ->forceFill(['answers' => ['wins' => 'Owner secret']])->save();
    $reader = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $reader->id, 'role' => HouseholdRole::Member]);
    $task = weeklyTask();

    $this->actingAs($reader)
        ->get(route('reviews.weekly.edit', '2026-11-30'))
        ->assertInertia(fn (Assert $page) => $page->where('review', null));

    $this->actingAs($reader)
        ->put(route('reviews.weekly.update', '2026-11-30'), ['status' => 'draft', 'priorities' => [['task_id' => $task->id, 'scheduled_on' => '2026-12-08']]])
        ->assertSessionHasErrors('priorities');

    $this->actingAs($reader)
        ->put(route('reviews.weekly.update', '2026-11-30'), ['status' => 'draft', 'priorities' => [['task_id' => $task->id]]])
        ->assertSessionHasNoErrors();

    expect($task->refresh()->scheduled_on)->toBeNull()
        ->and(WeeklyReview::query()->whereBelongsTo($reader)->sole()->priorities)->toBe([$task->id]);
});
