<?php

use App\Domains\Family\Models\FamilyMember;
use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Actions\CompleteTask;
use App\Domains\Tasks\Enums\TaskPriority;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

function taskFor(Household $household, array $attributes = []): Task
{
    return Task::factory()->create(['household_id' => $household->id, ...$attributes]);
}

test('a task is created in the user\'s household with an assignee and tags', function () {
    $member = FamilyMember::factory()->create(['household_id' => $this->household->id]);

    $this->actingAs($this->owner)->post(route('tasks.store'), [
        'title' => 'Book dentist',
        'assignee_family_member_id' => $member->id,
        'tags' => 'Health, health , calls',
        'household_id' => 999,
    ])->assertSessionHasNoErrors();

    $task = Task::query()->sole();

    expect($task->household_id)->toBe($this->household->id)
        ->and($task->status)->toBe(TaskStatus::Inbox)
        ->and($task->assignee_family_member_id)->toBe($member->id)
        ->and($task->tags->pluck('name')->sort()->values()->all())->toBe(['calls', 'health']);
});

test('another household\'s people and tasks cannot be referenced', function (string $field, Closure $foreignId) {
    $this->actingAs($this->owner)
        ->post(route('tasks.store'), ['title' => 'Sneaky', $field => $foreignId()])
        ->assertSessionHasErrors($field);
})->with([
    'assignee' => ['assignee_family_member_id', fn () => FamilyMember::factory()->create()->id],
    'parent' => ['parent_id', fn () => Task::factory()->create()->id],
]);

test('another household\'s task is not found', function (string $method, string $route) {
    $target = Task::factory()->create(['title' => 'Private']);

    $this->actingAs($this->owner)->{$method}(route($route, $target), ['title' => 'Changed'])->assertNotFound();

    expect($target->refresh()->title)->toBe('Private')->and($target->status)->toBe(TaskStatus::Next);
})->with([
    ['get', 'tasks.show'],
    ['patch', 'tasks.update'],
    ['post', 'tasks.complete'],
    ['delete', 'tasks.reopen'],
    ['post', 'tasks.archive'],
]);

test('completing twice records one completion and reopening keeps history', function () {
    $task = taskFor($this->household);

    $this->actingAs($this->owner)->post(route('tasks.complete', $task));
    $this->actingAs($this->owner)->post(route('tasks.complete', $task));

    expect($task->refresh()->status)->toBe(TaskStatus::Completed)
        ->and($task->completions()->count())->toBe(1);

    $this->actingAs($this->owner)->delete(route('tasks.reopen', $task));
    app(CompleteTask::class)->handle($task->refresh(), $this->owner);

    expect($task->completions()->count())->toBe(2);
});

test('marking a task important changes only its priority', function () {
    $this->actingAs($this->owner)->post(route('tasks.store'), ['title' => 'Book dentist', 'tags' => 'health', 'due_on' => '2026-12-10']);
    $task = Task::query()->sole();

    $this->patch(route('tasks.update', $task), ['priority' => 'high'])->assertSessionHasNoErrors();

    expect($task->refresh()->priority)->toBe(TaskPriority::High)
        ->and($task->title)->toBe('Book dentist')
        ->and($task->due_on?->toDateString())->toBe('2026-12-10')
        ->and($task->tags->pluck('name')->all())->toBe(['health']);
});

test('status cannot be set to completed by editing', function () {
    $task = taskFor($this->household);

    $this->actingAs($this->owner)
        ->patch(route('tasks.update', $task), ['status' => 'completed'])
        ->assertSessionHasErrors('status');
});

test('subtasks stay one level deep', function () {
    $parent = taskFor($this->household);
    $child = taskFor($this->household, ['parent_id' => $parent->id]);

    $this->actingAs($this->owner)
        ->post(route('tasks.store'), ['title' => 'Grandchild', 'parent_id' => $child->id])
        ->assertSessionHasErrors('parent_id');

    $this->actingAs($this->owner)
        ->patch(route('tasks.update', $parent), ['parent_id' => $parent->id])
        ->assertSessionHasErrors('parent_id');
});

test('views use the user\'s local date', function (string $view, array $expected) {
    $this->travelTo(CarbonImmutable::parse('2026-12-04 03:00:00 UTC')); // still Dec 3 in Chicago

    taskFor($this->household, ['title' => 'late', 'due_on' => '2026-12-02']);
    taskFor($this->household, ['title' => 'today', 'scheduled_on' => '2026-12-03']);
    taskFor($this->household, ['title' => 'tomorrow', 'due_on' => '2026-12-04']);
    taskFor($this->household, ['title' => 'waiting', 'status' => TaskStatus::Waiting]);
    taskFor($this->household, ['title' => 'someday', 'status' => TaskStatus::Someday]);
    taskFor($this->household, ['title' => 'done', 'status' => TaskStatus::Completed, 'due_on' => '2026-12-02']);
    taskFor($this->household, ['title' => 'archived', 'due_on' => '2026-12-02', 'archived_at' => now()]);

    $this->actingAs($this->owner)
        ->get(route('tasks.index', ['view' => $view]))
        ->assertInertia(fn (Assert $page) => $page->where('tasks.data', fn ($tasks) => collect($tasks)->pluck('title')->all() === $expected));
})->with([
    ['today', ['late', 'today']],
    ['overdue', ['late']],
    ['upcoming', ['tomorrow']],
    ['waiting', ['waiting']],
    ['someday', ['someday']],
    ['completed', ['done']],
]);
