<?php

use App\Domains\Household\Models\Asset;
use App\Domains\Household\Models\MaintenanceItem;
use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Enums\RecurrenceMode;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->asset = Asset::factory()->create(['household_id' => $this->household->id]);
});

function maintenanceFor(array $attributes = []): MaintenanceItem
{
    return MaintenanceItem::factory()->create(['asset_id' => test()->asset->id, ...$attributes]);
}

test('a schedule is created from the owner\'s choices', function () {
    $this->actingAs($this->owner)->post(route('maintenance.store'), [
        'asset_id' => $this->asset->id,
        'title' => 'Clean gutters',
        'repeat' => 'MONTHLY',
        'repeat_interval' => 6,
        'mode' => 'fixed',
        'due_on' => '2027-04-01',
    ])->assertSessionHasNoErrors();

    $item = MaintenanceItem::query()->sole();

    expect($item->recurrence_rule)->toBe('FREQ=MONTHLY;INTERVAL=6')
        ->and($item->getAttribute('household_id'))->toBe($this->household->id)
        ->and($item->due_on?->toDateString())->toBe('2027-04-01');
});

test('logging work keeps history and moves the next due date', function (RecurrenceMode $mode, string $next) {
    $item = maintenanceFor(['mode' => $mode]);

    $this->actingAs($this->owner)->post(route('maintenance.complete', $item), [
        'completed_on' => '2026-12-02',
        'cost' => '24.99',
        'provider' => 'Hardware store',
        'occurrence' => '2026-12-01',
    ])->assertSessionHasNoErrors();

    $log = $item->logs()->sole();

    expect($item->refresh()->due_on?->toDateString())->toBe($next)
        ->and($log->cost)->toBe('24.99')
        ->and($log->provider)->toBe('Hardware store')
        ->and($log->occurrence_key)->toBe('2026-12-01');
})->with([
    'fixed schedule' => [RecurrenceMode::Fixed, '2027-03-01'],
    'after completion' => [RecurrenceMode::AfterCompletion, '2027-03-02'],
]);

test('the same occurrence is logged once', function () {
    $item = maintenanceFor();

    foreach ([1, 2] as $attempt) {
        $this->actingAs($this->owner)->post(route('maintenance.complete', $item), ['completed_on' => '2026-12-02', 'occurrence' => '2026-12-01']);
    }

    expect($item->logs()->count())->toBe(1);
});

test('completion cannot be dated in the future or with a bad cost', function (array $payload, string $field) {
    $this->actingAs($this->owner)
        ->post(route('maintenance.complete', maintenanceFor()), ['completed_on' => '2026-12-02', ...$payload])
        ->assertSessionHasErrors($field);
})->with([
    'future date' => [['completed_on' => '2026-12-05'], 'completed_on'],
    'negative cost' => [['cost' => '-5'], 'cost'],
    'too many decimals' => [['cost' => '1.999'], 'cost'],
]);

test('another household\'s assets and items are off limits', function () {
    $foreign = MaintenanceItem::factory()->create();

    $this->actingAs($this->owner)->get(route('maintenance.show', $foreign))->assertNotFound();
    $this->actingAs($this->owner)->post(route('maintenance.complete', $foreign), ['completed_on' => '2026-12-02'])->assertNotFound();
    $this->actingAs($this->owner)
        ->post(route('maintenance.store'), ['asset_id' => $foreign->asset_id, 'title' => 'x', 'repeat' => 'YEARLY', 'repeat_interval' => 1, 'mode' => 'fixed', 'due_on' => '2027-01-01'])
        ->assertSessionHasErrors('asset_id');
});

test('items due within a week appear on Today', function () {
    maintenanceFor(['title' => 'Due soon', 'due_on' => '2026-12-08']);
    maintenanceFor(['title' => 'Later', 'due_on' => '2027-01-15']);

    $this->actingAs($this->owner)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('maintenance', 1)->where('maintenance.0.title', 'Due soon'));
});
