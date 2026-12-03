<?php

use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Identity\Models\Household;
use App\Domains\Reminders\Actions\DispatchDueReminders;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Jobs\DeliverReminder;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Tasks\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->task = Task::factory()->create(['household_id' => $this->household->id, 'title' => 'Renew insurance']);
});

test('scheduling the same reminder twice keeps one, stored in UTC', function () {
    foreach ([1, 2] as $attempt) {
        $this->actingAs($this->owner)
            ->post(route('reminders.store'), ['subject_type' => 'task', 'subject_id' => $this->task->id, 'remind_at' => '2026-12-04T08:30'])
            ->assertSessionHasNoErrors();
    }

    $reminder = Reminder::query()->sole();

    expect($reminder->scheduled_at->format('Y-m-d H:i'))->toBe('2026-12-04 14:30')
        ->and($reminder->title)->toBe('Renew insurance')
        ->and($reminder->recipient_user_id)->toBe($this->owner->id)
        ->and($reminder->status)->toBe(ReminderStatus::Pending);
});

test('reminders need a future time and a subject in the household', function (array $payload, string $error) {
    $this->actingAs($this->owner)
        ->post(route('reminders.store'), ['subject_type' => 'task', 'subject_id' => $this->task->id, 'remind_at' => '2026-12-04T08:30', ...$payload])
        ->assertSessionHasErrors($error);

    expect(Reminder::query()->count())->toBe(0);
})->with([
    'past time' => [['remind_at' => '2026-12-03T08:00'], 'remind_at'],
    'another household\'s task' => [fn () => ['subject_id' => Task::factory()->create()->id], 'subject_id'],
    'another household\'s event' => [fn () => ['subject_type' => 'event', 'subject_id' => CalendarEvent::factory()->create()->id], 'subject_id'],
    'unsupported subject' => [['subject_type' => 'household'], 'subject_type'],
]);

test('due reminders are claimed once and delivered once', function () {
    Queue::fake();
    $due = Reminder::factory()->create(['subject_id' => $this->task->id]);
    Reminder::factory()->create(['subject_id' => $this->task->id, 'scheduled_at' => now()->addMinute()]);

    expect(app(DispatchDueReminders::class)->handle())->toBe(1)
        ->and(app(DispatchDueReminders::class)->handle())->toBe(0);

    Queue::assertPushed(DeliverReminder::class, 1);

    $job = Queue::pushed(DeliverReminder::class)->sole();
    $job->handle();
    $sentAt = $due->refresh()->sent_at;
    $this->travel(5)->minutes();
    $job->handle();

    expect($due->refresh()->status)->toBe(ReminderStatus::Sent)
        ->and($due->sent_at?->equalTo($sentAt))->toBeTrue();
});

test('a lost claim is released and the old job can no longer deliver', function () {
    Queue::fake();
    $reminder = Reminder::factory()->create(['subject_id' => $this->task->id]);
    app(DispatchDueReminders::class)->handle();
    $lostJob = Queue::pushed(DeliverReminder::class)->sole();

    $this->travel(DispatchDueReminders::STALE_AFTER_MINUTES + 1)->minutes();
    app(DispatchDueReminders::class)->handle();
    $lostJob->handle();

    expect($reminder->refresh()->status)->toBe(ReminderStatus::Queued)
        ->and($reminder->claim_token)->not->toBe($lostJob->claimToken);
    Queue::assertPushed(DeliverReminder::class, 2);
});

test('a delivery that exhausts its retries is marked failed', function () {
    Queue::fake();
    $reminder = Reminder::factory()->create(['subject_id' => $this->task->id]);
    app(DispatchDueReminders::class)->handle();

    Queue::pushed(DeliverReminder::class)->sole()->failed(new RuntimeException('Mail server down'));

    expect($reminder->refresh()->status)->toBe(ReminderStatus::Failed);
});

test('a reminder belongs to its recipient', function (string $method, string $route) {
    $reminder = Reminder::factory()->create();

    $this->actingAs($this->owner)->{$method}(route($route, $reminder))->assertNotFound();

    expect($reminder->refresh()->status)->toBe(ReminderStatus::Pending);
})->with([['post', 'reminders.read'], ['delete', 'reminders.destroy']]);

test('only unsent reminders can be cancelled', function () {
    $reminder = Reminder::factory()->create(['subject_id' => $this->task->id, 'status' => ReminderStatus::Sent]);

    $this->actingAs($this->owner)->delete(route('reminders.destroy', $reminder))->assertSessionHasErrors('reminder');

    expect($reminder->refresh()->status)->toBe(ReminderStatus::Sent);
});
