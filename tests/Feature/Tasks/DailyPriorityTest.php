<?php

use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\DailyPriority;
use App\Domains\Tasks\Models\Task;

beforeEach(function () {
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->tasks = Task::factory()->count(4)->create(['household_id' => $this->household->id]);
});

function setPriorities(array $items)
{
    return test()->actingAs(test()->owner)->put(route('priorities.update', '2026-12-03'), ['priorities' => $items]);
}

test('up to three priorities are kept in order, new titles become planned tasks', function () {
    setPriorities([['task_id' => $this->tasks[1]->id], ['task_id' => '', 'title' => ''], ['title' => 'Renew passport']])->assertSessionHasNoErrors();

    $priorities = DailyPriority::query()->orderBy('position')->with('task')->get();
    $created = $priorities[1]->task;

    expect($priorities->pluck('position')->all())->toBe([1, 2])
        ->and($priorities[0]->task_id)->toBe($this->tasks[1]->id)
        ->and($created->title)->toBe('Renew passport')
        ->and($created->status)->toBe(TaskStatus::Scheduled)
        ->and($created->scheduled_on?->toDateString())->toBe('2026-12-03');

    setPriorities([['task_id' => $this->tasks[0]->id]]);

    expect(DailyPriority::query()->pluck('task_id')->all())->toBe([$this->tasks[0]->id]);
});

test('invalid priority sets are rejected', function (Closure $items, string $error) {
    setPriorities($items())->assertSessionHasErrors($error);

    expect(DailyPriority::query()->count())->toBe(0);
})->with([
    'four priorities' => [fn () => test()->tasks->map(fn (Task $task) => ['task_id' => $task->id])->all(), 'priorities'],
    'the same task twice' => [fn () => [['task_id' => test()->tasks[0]->id], ['task_id' => test()->tasks[0]->id]], 'priorities.0.task_id'],
    'another household\'s task' => [fn () => [['task_id' => Task::factory()->create()->id]], 'priorities.0.task_id'],
]);

test('only chosen unfinished priorities move to tomorrow', function () {
    [$open, $done, $skipped] = $this->tasks;
    $done->update(['status' => TaskStatus::Completed]);
    setPriorities([['task_id' => $open->id], ['task_id' => $done->id], ['task_id' => $skipped->id]]);

    $this->actingAs($this->owner)
        ->post(route('priorities.carry-over', '2026-12-03'), ['task_ids' => [$open->id, $done->id]])
        ->assertSessionHasNoErrors();

    expect($open->refresh()->scheduled_on?->toDateString())->toBe('2026-12-04')
        ->and($open->status)->toBe(TaskStatus::Scheduled)
        ->and($done->refresh()->scheduled_on)->toBeNull()
        ->and($skipped->refresh()->scheduled_on)->toBeNull()
        ->and(DailyPriority::query()->where('local_date', '2026-12-04')->pluck('task_id')->all())->toBe([$open->id]);
});
