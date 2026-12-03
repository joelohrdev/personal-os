<?php

use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

function repeatingTask(array $attributes, array $repeat): Task
{
    $task = Task::factory()->create(['household_id' => test()->household->id, ...$attributes]);

    test()->actingAs(test()->owner)->put(route('tasks.recurrence', $task), $repeat)->assertSessionHasNoErrors();

    return $task;
}

function completeOn(Task $task, string $utc, ?string $occurrence = null): Task
{
    test()->travelTo(CarbonImmutable::parse($utc));
    test()->actingAs(test()->owner)->post(route('tasks.complete', $task), ['occurrence' => $occurrence ?? $task->refresh()->due_on?->toDateString()]);

    return $task->refresh();
}

test('a fixed series moves to its next date and records the occurrence', function () {
    $task = repeatingTask(['due_on' => '2026-12-07', 'scheduled_on' => '2026-12-06'], ['repeat' => 'WEEKLY', 'mode' => 'fixed']);

    completeOn($task, '2026-12-04 15:00:00 UTC');

    expect($task->due_on?->toDateString())->toBe('2026-12-14')
        ->and($task->scheduled_on?->toDateString())->toBe('2026-12-13')
        ->and($task->status)->toBe(TaskStatus::Next)
        ->and($task->completions()->pluck('occurrence_key')->all())->toBe(['2026-12-07']);
});

test('a late completion of a fixed series skips the dates already passed', function () {
    $task = repeatingTask(['due_on' => '2026-12-01'], ['repeat' => 'WEEKLY', 'mode' => 'fixed']);

    expect(completeOn($task, '2026-12-10 15:00:00 UTC')->due_on?->toDateString())->toBe('2026-12-15');
});

test('an after-completion series counts from the local completion date', function () {
    $task = repeatingTask(['due_on' => '2026-11-20'], ['repeat' => 'MONTHLY', 'mode' => 'after_completion', 'repeat_interval' => 3]);

    // 03:00 UTC on 4 December is still 3 December in Chicago.
    expect(completeOn($task, '2026-12-04 03:00:00 UTC')->due_on?->toDateString())->toBe('2027-03-03');
});

test('the same occurrence cannot be completed twice', function () {
    $task = repeatingTask(['due_on' => '2026-12-07'], ['repeat' => 'DAILY', 'mode' => 'fixed']);

    completeOn($task, '2026-12-07 15:00:00 UTC', '2026-12-07');
    completeOn($task, '2026-12-07 15:00:05 UTC', '2026-12-07');

    expect($task->completions()->count())->toBe(1)
        ->and($task->due_on?->toDateString())->toBe('2026-12-08');
});

test('a series that has ended completes the task', function () {
    $task = repeatingTask(['due_on' => '2026-12-07'], ['repeat' => 'DAILY', 'mode' => 'fixed', 'repeat_count' => 2]);

    completeOn($task, '2026-12-07 15:00:00 UTC');
    completeOn($task, '2026-12-08 15:00:00 UTC');

    expect($task->status)->toBe(TaskStatus::Completed)
        ->and($task->completions()->count())->toBe(2);
});

test('a repeating task needs a due date', function () {
    $task = Task::factory()->create(['household_id' => $this->household->id]);

    $this->actingAs($this->owner)
        ->put(route('tasks.recurrence', $task), ['repeat' => 'DAILY', 'mode' => 'fixed'])
        ->assertSessionHasErrors('repeat');
});

test('dependencies stay in the household and never loop', function (Closure $target) {
    [$first, $second] = Task::factory()->count(2)->create(['household_id' => $this->household->id]);
    $first->dependencies()->attach($second);

    $this->actingAs($this->owner)
        ->post(route('tasks.dependencies.store', $second), ['depends_on_task_id' => $target($first, $second)->id])
        ->assertSessionHasErrors('depends_on_task_id');
})->with([
    'itself' => [fn (Task $first, Task $second) => $second],
    'a loop' => [fn (Task $first, Task $second) => $first],
    'another household' => [fn () => Task::factory()->create()],
]);

test('a dependency can be added and removed', function () {
    [$first, $second] = Task::factory()->count(2)->create(['household_id' => $this->household->id]);

    $this->actingAs($this->owner)->post(route('tasks.dependencies.store', $first), ['depends_on_task_id' => $second->id])->assertSessionHasNoErrors();
    expect($first->dependencies()->pluck('tasks.id')->all())->toBe([$second->id]);

    $this->actingAs($this->owner)->delete(route('tasks.dependencies.destroy', [$first, $second]));
    expect($first->dependencies()->count())->toBe(0);
});
