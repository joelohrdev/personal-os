<?php

use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Reviews\Enums\ReviewStatus;
use App\Domains\Reviews\Models\DailyReview;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

test('a review is saved as a draft, completed and reopened as the same entry', function () {
    $url = route('reviews.update', ['date' => '2026-12-03', 'type' => 'evening']);

    $this->actingAs($this->owner)->put($url, ['mood' => 4, 'answers' => ['went_well' => ' Pancakes ', 'unknown' => 'dropped'], 'status' => 'draft'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->put($url, ['mood' => 5, 'answers' => ['went_well' => 'Pancakes'], 'status' => 'completed']);

    $review = DailyReview::query()->sole();

    expect($review->status)->toBe(ReviewStatus::Completed)
        ->and($review->completed_at)->not->toBeNull()
        ->and($review->mood)->toBe(5)
        ->and($review->answers)->toBe(['went_well' => 'Pancakes']);

    $this->actingAs($this->owner)->put($url, ['answers' => [], 'status' => 'draft']);

    expect($review->refresh()->status)->toBe(ReviewStatus::Draft)
        ->and($review->completed_at)->toBeNull()
        ->and(DailyReview::query()->count())->toBe(1);
});

test('morning and evening reviews are separate entries', function () {
    foreach (['morning', 'evening'] as $type) {
        $this->actingAs($this->owner)->put(route('reviews.update', ['date' => '2026-12-03', 'type' => $type]), ['status' => 'draft']);
    }

    expect(DailyReview::query()->count())->toBe(2);
});

test('scores must be between one and five', function (string $field, int $value) {
    $this->actingAs($this->owner)
        ->put(route('reviews.update', ['date' => '2026-12-03', 'type' => 'morning']), [$field => $value, 'status' => 'draft'])
        ->assertSessionHasErrors($field);
})->with([['mood', 0], ['energy', 6], ['sleep_quality', 6]]);

test('answers never change tasks', function () {
    $task = Task::factory()->create(['household_id' => $this->household->id, 'title' => 'Call the dentist']);

    $this->actingAs($this->owner)->put(route('reviews.update', ['date' => '2026-12-03', 'type' => 'evening']), [
        'answers' => ['went_well' => 'Call the dentist: done!'],
        'status' => 'completed',
    ]);

    expect($task->refresh()->status)->toBe(TaskStatus::Next);
});

test('reviews are private to their author', function () {
    $member = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);
    DailyReview::factory()->create(['user_id' => $this->owner->id, 'local_date' => '2026-12-03', 'answers' => ['grateful' => 'secret']]);

    $this->actingAs($member)
        ->get(route('reviews.edit', ['date' => '2026-12-03', 'type' => 'morning']))
        ->assertInertia(fn (Assert $page) => $page->where('review', null));

    $this->actingAs($member)
        ->get(route('reviews.index', ['search' => 'secret']))
        ->assertInertia(fn (Assert $page) => $page->has('reviews.data', 0));

    $this->actingAs($this->owner)
        ->get(route('reviews.index', ['search' => 'secret']))
        ->assertInertia(fn (Assert $page) => $page->has('reviews.data', 1));
});

test('unknown dates and review types are not found', function (string $date, string $type) {
    $this->actingAs($this->owner)->get("/reviews/{$date}/{$type}")->assertNotFound();
})->with([['2026-02-30', 'morning'], ['2026-12-03', 'weekly']]);
