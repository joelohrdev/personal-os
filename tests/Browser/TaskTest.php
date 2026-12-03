<?php

use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;

test('the owner can add and complete a task', function () {
    $this->actingAs(Household::factory()->create()->owner);

    visit('/tasks')
        ->fill('title', 'Water the plants')
        ->click('@add-task-button')
        ->assertSee('Water the plants')
        ->click('[aria-label="Complete Water the plants"]')
        ->assertSee('No tasks in this view.')
        ->assertNoJavaScriptErrors();

    expect(Task::query()->sole()->status)->toBe(TaskStatus::Completed);
});
