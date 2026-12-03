<?php

use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;

beforeEach(function () {
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

test('captured text lands in the user\'s inbox', function () {
    $this->actingAs($this->owner)
        ->post(route('inbox.store'), ['raw_text' => 'Call the dentist', 'household_id' => 999])
        ->assertSessionHasNoErrors();

    $item = InboxItem::query()->sole();

    expect($item->getAttribute('household_id'))->toBe($this->household->id)
        ->and($item->processed_at)->toBeNull();
});

test('an item becomes a task exactly once', function () {
    $item = InboxItem::factory()->create(['household_id' => $this->household->id, 'raw_text' => "Oil change\nask about tyres"]);
    $payload = ['resolution' => 'task', 'title' => 'Oil change', 'scheduled_on' => '2026-12-10'];

    $this->actingAs($this->owner)->post(route('inbox.process', $item), $payload)->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('inbox.process', $item), $payload)->assertSessionHasErrors('resolution');

    $task = Task::query()->sole();

    expect($task->status)->toBe(TaskStatus::Scheduled)
        ->and($task->description)->toBe("Oil change\nask about tyres")
        ->and($item->refresh()->target?->is($task))->toBeTrue()
        ->and($item->processed_at)->not->toBeNull();
});

test('dismissing an item creates nothing', function () {
    $item = InboxItem::factory()->create(['household_id' => $this->household->id]);

    $this->actingAs($this->owner)->post(route('inbox.process', $item), ['resolution' => 'dismiss']);

    expect($item->refresh()->processed_at)->not->toBeNull()
        ->and($item->target_type)->toBeNull()
        ->and(Task::query()->count())->toBe(0);
});

test('unsupported targets are rejected', function () {
    $item = InboxItem::factory()->create(['household_id' => $this->household->id]);

    $this->actingAs($this->owner)
        ->post(route('inbox.process', $item), ['resolution' => 'household'])
        ->assertSessionHasErrors('resolution');

    expect($item->refresh()->processed_at)->toBeNull();
});

test('another household\'s item cannot be processed', function () {
    $item = InboxItem::factory()->create();

    $this->actingAs($this->owner)
        ->post(route('inbox.process', $item), ['resolution' => 'dismiss'])
        ->assertNotFound();

    expect($item->refresh()->processed_at)->toBeNull();
});
