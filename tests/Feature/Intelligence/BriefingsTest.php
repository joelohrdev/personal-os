<?php

use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Intelligence\Contracts\LanguageModel;
use App\Domains\Intelligence\Drivers\FakeModel;
use App\Domains\Intelligence\Enums\AiCategory;
use App\Domains\Intelligence\Support\AiSettings;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->model = new FakeModel;
    app()->instance(LanguageModel::class, $this->model);
});

/**
 * @param  list<AiCategory>  $categories
 */
function allowAi(User $user, array $categories): void
{
    app(AiSettings::class)->update($user, true, $categories);
}

test('a briefing links each point to the records it cites and drops made-up ids', function () {
    $task = Task::factory()->create(['household_id' => $this->household->id, 'status' => 'next', 'title' => 'Renew passport']);
    allowAi($this->owner, [AiCategory::Tasks]);
    $this->model->push(['headline' => 'One thing today', 'points' => [['text' => 'Renew the passport.', 'source_ids' => ["task:{$task->id}", 'task:99999']]]]);

    $this->actingAs($this->owner)->get(route('briefings.show', 'daily'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('briefings/show')
            ->where('enabled', true)
            ->missing('briefing')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('briefing.ok', true)
                ->where('briefing.headline', 'One thing today')
                ->where('briefing.points.0.sources', [['id' => "task:{$task->id}", 'title' => 'Renew passport', 'url' => route('tasks.show', $task)]])));

    expect(Task::query()->count())->toBe(1);
});

test('a briefing is reused for the day until refreshed', function () {
    allowAi($this->owner, [AiCategory::Tasks]);
    $this->model->push(['headline' => 'First', 'points' => []])->push(['headline' => 'Second', 'points' => []]);

    foreach (['First', 'First', 'Second'] as $index => $headline) {
        $this->actingAs($this->owner)->get(route('briefings.show', ['daily', 'fresh' => $index === 2 ? 1 : null]))
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->where('briefing.headline', $headline)));
    }

    expect($this->model->requests)->toHaveCount(2);
});

test('with AI off the briefing page explains and asks nothing', function () {
    $this->actingAs($this->owner)->get(route('briefings.show', 'week'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('enabled', false)
            ->loadDeferredProps(fn (Assert $reload) => $reload->where('briefing.ok', false)));

    expect($this->model->requests)->toBe([]);
});

test('an unknown briefing kind is not found', function () {
    $this->actingAs($this->owner)->get('/briefings/everything')->assertNotFound();
});

test('a malformed answer shows an error instead of a briefing', function () {
    allowAi($this->owner, [AiCategory::Tasks]);
    $this->model->push(['headline' => 'x', 'points' => [['text' => 'y']]]);

    $this->actingAs($this->owner)->get(route('briefings.show', 'review'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->where('briefing.ok', false)));
});

test('capture suggestions propose tasks without creating anything', function () {
    $item = InboxItem::factory()->create(['household_id' => $this->household->id, 'raw_text' => 'call plumber friday, buy milk']);
    allowAi($this->owner, [AiCategory::Inbox]);
    $this->model->push(['tasks' => [
        ['title' => 'Call the plumber', 'due_on' => '2026-12-04', 'priority' => 'normal'],
        ['title' => 'Buy milk', 'due_on' => 'friday', 'priority' => 'low'],
    ]]);

    $this->actingAs($this->owner)->postJson(route('inbox.suggest', $item))
        ->assertOk()
        ->assertExactJson(['tasks' => [
            ['title' => 'Call the plumber', 'due_on' => '2026-12-04', 'priority' => 'normal'],
            ['title' => 'Buy milk', 'due_on' => null, 'priority' => 'low'],
        ]]);

    expect(Task::query()->count())->toBe(0)
        ->and($item->refresh()->processed_at)->toBeNull()
        ->and($this->model->requests[0]['input'])->toContain('call plumber friday');
});

test('capture suggestions need inbox notes to be shared', function () {
    $item = InboxItem::factory()->create(['household_id' => $this->household->id]);
    allowAi($this->owner, [AiCategory::Tasks]);

    $this->actingAs($this->owner)->postJson(route('inbox.suggest', $item))->assertStatus(503);

    expect($this->model->requests)->toBe([]);
});

test('another household\'s inbox items cannot be suggested or split', function (string $route) {
    $item = InboxItem::factory()->create(['household_id' => $this->household->id]);
    $outsider = Household::factory()->create()->owner;
    allowAi($outsider, [AiCategory::Inbox]);

    $this->actingAs($outsider)->postJson(route($route, $item), ['tasks' => [['title' => 'x']]])->assertNotFound();

    expect($this->model->requests)->toBe([]);
})->with(['inbox.suggest', 'inbox.split']);

test('approving a split creates the chosen tasks once and processes the item', function () {
    $item = InboxItem::factory()->create(['household_id' => $this->household->id, 'raw_text' => 'plumber + milk']);

    $this->actingAs($this->owner)->post(route('inbox.split', $item), ['tasks' => [
        ['title' => 'Call the plumber', 'due_on' => '2026-12-04', 'priority' => 'high'],
        ['title' => 'Buy milk'],
    ]])->assertSessionHasNoErrors();

    $tasks = Task::query()->orderBy('id')->get();

    expect($tasks->pluck('title')->all())->toBe(['Call the plumber', 'Buy milk'])
        ->and($tasks[0]->due_on?->toDateString())->toBe('2026-12-04')
        ->and($tasks[0]->description)->toBe('plumber + milk')
        ->and($item->refresh()->processed_at)->not->toBeNull()
        ->and($item->target_id)->toBe($tasks[0]->id);

    $this->actingAs($this->owner)->post(route('inbox.split', $item), ['tasks' => [['title' => 'Again']]])->assertSessionHasErrors('tasks');

    expect(Task::query()->count())->toBe(2);
});

test('split tasks are validated', function (array $tasks) {
    $item = InboxItem::factory()->create(['household_id' => $this->household->id]);

    $this->actingAs($this->owner)->post(route('inbox.split', $item), ['tasks' => $tasks])->assertSessionHasErrors();

    expect(Task::query()->count())->toBe(0);
})->with([
    'none' => [[]],
    'no title' => [[['due_on' => '2026-12-04']]],
    'bad date' => [[['title' => 'x', 'due_on' => 'friday']]],
    'bad priority' => [[['title' => 'x', 'priority' => 'urgent']]],
]);

test('the inbox offers suggestions only to people who share inbox notes', function () {
    $member = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);
    allowAi($this->owner, [AiCategory::Inbox]);

    $this->actingAs($this->owner)->get(route('inbox.index'))->assertInertia(fn (Assert $page) => $page->where('canSuggest', true));
    $this->actingAs($member)->get(route('inbox.index'))->assertInertia(fn (Assert $page) => $page->where('canSuggest', false));
    $this->actingAs($this->owner)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('aiEnabled', true));
});
