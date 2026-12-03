<?php

use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Journal\Enums\LearningStatus;
use App\Domains\Journal\Models\JournalEntry;
use App\Domains\Journal\Models\LearningItem;
use App\Domains\Reviews\Models\DailyReview;
use App\Domains\Reviews\Models\WeeklyReview;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

function entryFor(array $attributes = []): JournalEntry
{
    return JournalEntry::factory()->create(['household_id' => test()->household->id, ...$attributes]);
}

function learningFor(array $attributes = []): LearningItem
{
    return LearningItem::factory()->create(['household_id' => test()->household->id, ...$attributes]);
}

test('entries are saved with tidy tags', function () {
    $this->actingAs($this->owner)
        ->post(route('journal.store'), ['kind' => 'memory', 'local_date' => '2026-12-01', 'title' => 'First snow', 'body' => 'Sledding **all** day.', 'tags' => ' #Family, winter,family ,, '])
        ->assertSessionHasNoErrors();

    $entry = JournalEntry::query()->sole();

    expect($entry->tags)->toBe(['family', 'winter'])
        ->and($entry->user_id)->toBe($this->owner->id);
});

test('tags are limited in number and length', function (string $tags) {
    $this->actingAs($this->owner)
        ->post(route('journal.store'), ['kind' => 'entry', 'local_date' => '2026-12-01', 'body' => 'x', 'tags' => $tags])
        ->assertSessionHasErrors('tags');
})->with([
    'eleven tags' => [implode(',', range(1, 11))],
    'a long tag' => [str_repeat('a', 33)],
]);

test('written text is rendered without running scripts or unsafe links', function () {
    $entry = entryFor(['body' => "Hello <script>alert(1)</script> <img src=x onerror=alert(1)>\n\n[click](javascript:alert(1)) and [site](https://example.com)"]);

    $this->actingAs($this->owner)->get(route('journal.show', $entry))
        ->assertInertia(fn (Assert $page) => $page
            ->component('journal/show')
            ->where('entry.body_html', function (string $html) {
                return ! str_contains($html, '<script')
                    && ! str_contains($html, '<img')
                    && str_contains($html, '&lt;script&gt;')
                    && ! str_contains($html, 'javascript:')
                    && str_contains($html, 'href="https://example.com"');
            }));
});

test('entries can be searched by words and filtered by tag and kind', function () {
    $snow = entryFor(['kind' => 'memory', 'title' => 'First snow', 'body' => 'Sledding', 'tags' => ['winter']]);
    $percent = entryFor(['body' => 'Saved 100% of the budget', 'tags' => ['money']]);
    entryFor(['body' => 'Quiet day', 'tags' => ['winter']]);
    JournalEntry::factory()->create(['body' => 'Sledding with the neighbours']);

    $ids = fn (array $query) => collect(test()->actingAs(test()->owner)->get(route('journal.index', $query))->viewData('page')['props']['entries']['data'])->pluck('id')->all();

    expect($ids(['search' => 'sledding']))->toBe([$snow->id])
        ->and($ids(['search' => '100%']))->toBe([$percent->id])
        ->and($ids(['search' => '%']))->toBe([$percent->id])
        ->and($ids(['tag' => 'winter', 'kind' => 'memory']))->toBe([$snow->id])
        ->and(count($ids(['tag' => 'winter'])))->toBe(2);
});

test('memories from this day in earlier years come back', function () {
    $old = entryFor(['local_date' => '2024-12-03', 'title' => 'Two years ago']);
    entryFor(['local_date' => '2026-12-03']);
    entryFor(['local_date' => '2025-12-04']);

    $this->actingAs($this->owner)->get(route('journal.index'))
        ->assertInertia(fn (Assert $page) => $page->has('onThisDay', 1)->where('onThisDay.0.id', $old->id));
});

test('learning items keep only web links and record when they are finished', function () {
    $this->actingAs($this->owner)
        ->post(route('learning.store'), ['kind' => 'bookmark', 'status' => 'to_explore', 'title' => 'Evil', 'url' => 'javascript:alert(1)'])
        ->assertSessionHasErrors('url');

    $this->actingAs($this->owner)
        ->post(route('learning.store'), ['kind' => 'book', 'status' => 'in_progress', 'title' => 'Deep Work', 'url' => 'https://example.com/book', 'tags' => 'focus'])
        ->assertSessionHasNoErrors();

    $item = LearningItem::query()->sole();
    expect($item->finished_at)->toBeNull();

    $this->actingAs($this->owner)->put(route('learning.update', $item), ['kind' => 'book', 'status' => 'done', 'title' => 'Deep Work', 'body' => 'Notes', 'tags' => 'focus']);
    expect($item->refresh()->status)->toBe(LearningStatus::Done)
        ->and($item->finished_at)->not->toBeNull();

    $this->actingAs($this->owner)->put(route('learning.update', $item), ['kind' => 'book', 'status' => 'in_progress', 'title' => 'Deep Work']);
    expect($item->refresh()->finished_at)->toBeNull();
});

test('learning notes can be filtered by status and searched', function () {
    $reading = learningFor(['title' => 'Rust book', 'status' => LearningStatus::InProgress, 'tags' => ['code']]);
    learningFor(['title' => 'Pottery class', 'status' => LearningStatus::ToExplore]);

    $this->actingAs($this->owner)->get(route('learning.index', ['status' => 'in_progress', 'search' => 'rust']))
        ->assertInertia(fn (Assert $page) => $page->has('items.data', 1)->where('items.data.0.id', $reading->id)->where('tags', ['code']));
});

test('journal and learning notes are private to their author', function (Closure $actor) {
    $entry = entryFor();
    $item = learningFor();
    $user = $actor();

    $this->actingAs($user)->get(route('journal.show', $entry))->assertNotFound();
    $this->actingAs($user)->put(route('journal.update', $entry), ['kind' => 'entry', 'local_date' => '2026-12-01', 'body' => 'x'])->assertNotFound();
    $this->actingAs($user)->delete(route('journal.destroy', $entry))->assertNotFound();
    $this->actingAs($user)->get(route('learning.show', $item))->assertNotFound();
    $this->actingAs($user)->put(route('learning.update', $item), ['kind' => 'note', 'status' => 'done', 'title' => 'x'])->assertNotFound();
    $this->actingAs($user)->delete(route('learning.destroy', $item))->assertNotFound();

    $this->actingAs($user)->get(route('journal.index'))->assertInertia(fn (Assert $page) => $page->has('entries.data', 0));
    $this->actingAs($user)->get(route('learning.index'))->assertInertia(fn (Assert $page) => $page->has('items.data', 0));

    expect(JournalEntry::query()->count())->toBe(1)
        ->and(LearningItem::query()->count())->toBe(1);
})->with([
    'another household' => [fn () => Household::factory()->create()->owner],
    'a member of the same household' => [function () {
        $member = User::factory()->create();
        test()->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);

        return $member;
    }],
]);

test('a household member keeps their own private journal', function () {
    $member = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);

    $this->actingAs($member)
        ->post(route('journal.store'), ['kind' => 'entry', 'local_date' => '2026-12-01', 'body' => 'Mine'])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->owner)->get(route('journal.index'))->assertInertia(fn (Assert $page) => $page->has('entries.data', 0));
});

test('review search finds daily and weekly answers, only your own', function () {
    $this->owner->forceFill(['created_at' => '2026-01-01 00:00:00'])->save();
    DailyReview::factory()->create(['user_id' => $this->owner->id, 'local_date' => '2026-12-01'])->forceFill(['answers' => ['grateful' => 'The garden harvest']])->save();
    $week = WeeklyReview::factory()->create(['user_id' => $this->owner->id, 'week_start' => '2026-11-23']);
    $week->forceFill(['answers' => ['wins' => 'Garden beds built']])->save();
    WeeklyReview::factory()->create(['week_start' => '2026-11-23'])->forceFill(['answers' => ['wins' => 'Their garden']])->save();

    $this->actingAs($this->owner)->get(route('reviews.index', ['search' => 'garden']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('reviews.data', 1)
            ->has('weeklyMatches', 1)
            ->where('weeklyMatches.0.id', $week->id));

    $this->actingAs($this->owner)->get(route('reviews.index'))
        ->assertInertia(fn (Assert $page) => $page->where('weeklyMatches', []));
});
