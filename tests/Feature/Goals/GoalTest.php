<?php

use App\Domains\Goals\Enums\GoalLevel;
use App\Domains\Goals\Enums\GoalStatus;
use App\Domains\Goals\Enums\ProgressMode;
use App\Domains\Goals\Models\Goal;
use App\Domains\Goals\Models\GoalMilestone;
use App\Domains\Goals\Models\LifeArea;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

function goalFor(array $attributes = []): Goal
{
    return Goal::factory()->create(['household_id' => test()->household->id, ...$attributes]);
}

function percentOf(Goal $goal): ?int
{
    $percent = null;

    test()->actingAs(test()->owner)->get(route('goals.show', $goal))
        ->assertInertia(function (Assert $page) use (&$percent) {
            $percent = $page->toArray()['props']['goal']['percent'];
        });

    return $percent;
}

test('a household gets the default life areas once and keeps its own changes', function () {
    $this->actingAs($this->owner)->get(route('goals.index'))->assertOk();

    expect(LifeArea::query()->forHousehold($this->household)->orderBy('position')->pluck('name')->all())
        ->toBe(array_column(LifeArea::DEFAULTS, 'name'));

    LifeArea::query()->forHousehold($this->household)->where('name', 'Career')->sole()->forceFill(['archived_at' => now()])->save();
    LifeArea::query()->forHousehold($this->household)->where('name', 'Learning')->sole()->update(['name' => 'Reading']);
    $this->actingAs($this->owner)->get(route('life-areas.index'))->assertOk();

    expect(LifeArea::query()->forHousehold($this->household)->count())->toBe(8)
        ->and(LifeArea::query()->forHousehold($this->household)->where('name', 'Learning')->exists())->toBeFalse();
});

test('custom areas can be added, and archiving hides an area from new goals without losing its goals', function () {
    $this->actingAs($this->owner)->post(route('life-areas.store'), ['name' => 'Faith', 'color' => '#7c3aed'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('life-areas.store'), ['name' => 'Faith', 'color' => '#7c3aed'])->assertSessionHasErrors('name');

    $area = LifeArea::query()->forHousehold($this->household)->where('name', 'Faith')->sole();
    $goal = goalFor(['life_area_id' => $area->id]);

    $this->actingAs($this->owner)->put(route('life-areas.update', $area), ['name' => 'Faith', 'color' => '#7c3aed', 'archived' => true]);

    expect($area->refresh()->archived_at)->not->toBeNull()
        ->and($goal->refresh()->life_area_id)->toBe($area->id);

    $this->actingAs($this->owner)->get(route('goals.index'))
        ->assertInertia(fn (Assert $page) => $page->where('lifeAreas', fn ($areas) => collect($areas)->doesntContain('id', $area->id)));

    $this->actingAs($this->owner)->get(route('goals.show', $goal))
        ->assertInertia(fn (Assert $page) => $page->where('lifeAreas', fn ($areas) => collect($areas)->contains('id', $area->id)));
});

test('goals follow the vision, annual, 90-day hierarchy', function (string $level, ?string $parentLevel, bool $valid) {
    $parent = $parentLevel === null ? null : goalFor(['level' => $parentLevel]);

    $response = $this->actingAs($this->owner)->post(route('goals.store'), [
        'title' => 'Run a half marathon',
        'level' => $level,
        'parent_id' => $parent?->id,
        'progress_mode' => 'manual',
    ]);

    $valid ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('parent_id');
})->with([
    'annual under a vision' => ['annual', 'vision', true],
    '90-day under an annual goal' => ['quarter', 'annual', true],
    'standalone 90-day objective' => ['quarter', null, true],
    '90-day under a vision' => ['quarter', 'vision', false],
    'vision under anything' => ['vision', 'annual', false],
]);

test('goal details are validated', function (array $overrides, string $field) {
    $this->actingAs($this->owner)
        ->post(route('goals.store'), ['title' => 'Save for a car', 'level' => 'annual', 'progress_mode' => 'manual', ...$overrides])
        ->assertSessionHasErrors($field);
})->with([
    'metric without a target' => [['progress_mode' => 'metric'], 'target_value'],
    'due before start' => [['start_on' => '2027-01-10', 'due_on' => '2027-01-01'], 'due_on'],
    'another household\'s parent' => [fn () => ['parent_id' => Goal::factory()->create(['level' => GoalLevel::Vision])->id], 'parent_id'],
    'another household\'s area' => [fn () => ['life_area_id' => LifeArea::query()->forceCreate(['household_id' => Household::factory()->create()->id, 'name' => 'Theirs', 'color' => '#000000'])->id], 'life_area_id'],
]);

test('a goal with goals under it cannot change level', function () {
    $annual = goalFor(['level' => GoalLevel::Annual]);
    goalFor(['level' => GoalLevel::Quarter, 'parent_id' => $annual->id]);

    $this->actingAs($this->owner)
        ->put(route('goals.update', $annual), ['title' => $annual->title, 'level' => 'vision', 'progress_mode' => 'manual'])
        ->assertSessionHasErrors('level');
});

test('progress is computed as each mode defines it', function (Closure $build, ?int $expected) {
    expect(percentOf($build()))->toBe($expected);
})->with([
    'manual, never set' => [fn () => goalFor(), null],
    'manual' => [fn () => tap(goalFor(['progress_mode' => ProgressMode::Manual])->forceFill(['progress' => 40]))->save(), 40],
    'metric, counting down' => [fn () => tap(goalFor(['progress_mode' => ProgressMode::Metric, 'start_value' => 200, 'target_value' => 180])->forceFill(['current_value' => 190]))->save(), 50],
    'metric, past the target' => [fn () => tap(goalFor(['progress_mode' => ProgressMode::Metric, 'start_value' => 0, 'target_value' => 12])->forceFill(['current_value' => 15]))->save(), 100],
    'metric, no value yet' => [fn () => goalFor(['progress_mode' => ProgressMode::Metric, 'target_value' => 12]), null],
    'milestones' => [function () {
        $goal = goalFor(['progress_mode' => ProgressMode::Milestones]);
        $goal->milestones()->createMany([['title' => 'A'], ['title' => 'B'], ['title' => 'C']]);
        $goal->milestones()->first()->forceFill(['completed_at' => now()])->save();

        return $goal;
    }, 33],
    'tasks, ignoring cancelled ones' => [function () {
        $goal = goalFor(['progress_mode' => ProgressMode::Tasks]);
        foreach ([TaskStatus::Completed, TaskStatus::Next, TaskStatus::Cancelled] as $status) {
            Task::factory()->create(['household_id' => test()->household->id, 'goal_id' => $goal->id, 'status' => $status]);
        }

        return $goal;
    }, 50],
    'children, skipping unmeasured ones' => [function () {
        $vision = goalFor(['level' => GoalLevel::Vision, 'progress_mode' => ProgressMode::Children]);
        goalFor(['parent_id' => $vision->id])->forceFill(['progress' => 20])->save();
        goalFor(['parent_id' => $vision->id])->forceFill(['progress' => 60])->save();
        goalFor(['parent_id' => $vision->id]);

        return $vision;
    }, 40],
]);

test('progress updates build a history and carry their value and status onto the goal', function () {
    $goal = goalFor(['progress_mode' => ProgressMode::Metric, 'start_value' => 0, 'target_value' => 10, 'unit' => 'books']);

    $this->actingAs($this->owner)->post(route('goals.updates.store', $goal), ['value' => 4, 'note' => 'Finished Dune'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('goals.updates.store', $goal), ['status' => 'on_hold'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('goals.updates.store', $goal), [])->assertSessionHasErrors('note');

    $goal->refresh();

    expect($goal->current_value)->toBe('4.00')
        ->and($goal->status)->toBe(GoalStatus::OnHold)
        ->and($goal->updates()->count())->toBe(2)
        ->and(percentOf($goal))->toBe(40);

    $this->actingAs($this->owner)
        ->get(route('reviews.weekly.edit', '2026-11-30'))
        ->assertInertia(fn (Assert $page) => $page->where('summary.goals.updates', 2));
});

test('milestones can be completed and reopened', function () {
    $goal = goalFor();

    $this->actingAs($this->owner)->post(route('goals.milestones.store', $goal), ['title' => 'Sign up', 'due_on' => '2027-01-15'])->assertSessionHasNoErrors();
    $milestone = GoalMilestone::query()->sole();

    $this->actingAs($this->owner)->patch(route('goals.milestones.update', $milestone), ['completed' => true]);
    expect($milestone->refresh()->completed_at)->not->toBeNull();

    $this->actingAs($this->owner)->patch(route('goals.milestones.update', $milestone), ['completed' => false]);
    expect($milestone->refresh()->completed_at)->toBeNull();
});

test('tasks can be linked to the household\'s own goals and life areas', function () {
    $goal = goalFor();
    $task = Task::factory()->create(['household_id' => $this->household->id]);
    $foreign = Goal::factory()->create();

    $this->actingAs($this->owner)->put(route('tasks.update', $task), ['goal_id' => $foreign->id])->assertSessionHasErrors('goal_id');
    $this->actingAs($this->owner)->put(route('tasks.update', $task), ['goal_id' => $goal->id])->assertSessionHasNoErrors();

    expect($task->refresh()->goal_id)->toBe($goal->id);
});

test('another household\'s goals are not found', function (string $method, Closure $route) {
    $this->actingAs(Household::factory()->create()->owner)
        ->{$method}($route(), ['title' => 'x', 'level' => 'annual', 'progress_mode' => 'manual', 'note' => 'x', 'completed' => true, 'name' => 'x', 'color' => '#000000'])
        ->assertNotFound();
})->with([
    ['get', fn () => route('goals.show', goalFor())],
    ['put', fn () => route('goals.update', goalFor())],
    ['delete', fn () => route('goals.destroy', goalFor())],
    ['post', fn () => route('goals.updates.store', goalFor())],
    ['post', fn () => route('goals.milestones.store', goalFor())],
    ['patch', fn () => route('goals.milestones.update', goalFor()->milestones()->create(['title' => 'x']))],
    ['put', fn () => route('life-areas.update', LifeArea::query()->forceCreate(['household_id' => test()->household->id, 'name' => 'Mine', 'color' => '#000000']))],
]);

test('household members can view goals but only the owner can change them', function () {
    $reader = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $reader->id, 'role' => HouseholdRole::Member]);
    $goal = goalFor();

    $this->actingAs($reader)->get(route('goals.show', $goal))->assertOk();
    $this->actingAs($reader)->post(route('goals.store'), ['title' => 'x', 'level' => 'annual', 'progress_mode' => 'manual'])->assertForbidden();
    $this->actingAs($reader)->post(route('goals.updates.store', $goal), ['note' => 'x'])->assertForbidden();
    $this->actingAs($reader)->post(route('life-areas.store'), ['name' => 'x', 'color' => '#000000'])->assertForbidden();
});
