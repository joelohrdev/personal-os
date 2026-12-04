<?php

use App\Domains\Identity\Models\Household;
use App\Domains\Reviews\Enums\ReviewStatus;
use App\Domains\Reviews\Models\DailyReview;
use App\Domains\Tasks\Models\DailyPriority;

test('the owner sets priorities and completes a morning review', function () {
    $this->actingAs(Household::factory()->create()->owner);

    visit('/reviews/2026-12-03/morning')
        ->fill('#priority-title-0', 'Book flights')
        ->fill('#priority-title-1', 'Call mom')
        ->click('@save-priorities-button')
        ->assertSee('Priorities saved.')
        ->click('#mood')
        ->click('[role="option"] >> text="4"')
        ->fill('#answer-grateful', 'Coffee')
        ->click('@complete-review-button')
        ->assertSee('Review completed.')
        ->assertNoJavaScriptErrors();

    expect(DailyPriority::query()->count())->toBe(2)
        ->and(DailyReview::query()->sole()->status)->toBe(ReviewStatus::Completed);
});
