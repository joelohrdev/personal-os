<?php

use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Models\Task;

test('the owner can capture from anywhere and turn it into a task', function () {
    $this->actingAs(Household::factory()->create()->owner);

    visit('/dashboard')
        ->click('@quick-capture-button')
        ->fill('raw_text', 'Look into a camera lens')
        ->click('@capture-save-button')
        ->assertSee('Captured to inbox.')
        ->navigate('/inbox')
        ->assertSee('Look into a camera lens')
        ->click('Make task')
        ->click('@create-task-from-item-button')
        ->assertSee('Your inbox is clear.')
        ->assertNoJavaScriptErrors();

    expect(Task::query()->sole()->title)->toBe('Look into a camera lens');
});
