<?php

use App\Domains\Finance\Models\Bill;
use App\Domains\Finance\Models\BillPayment;
use App\Domains\Finance\Models\SavingsGoal;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC')); // Thursday 09:00 in Chicago
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

function billFor(array $attributes = []): Bill
{
    return Bill::factory()->create(['household_id' => test()->household->id, ...$attributes]);
}

function savingsFor(array $attributes = []): SavingsGoal
{
    return SavingsGoal::factory()->create(['household_id' => test()->household->id, ...$attributes]);
}

/**
 * @return array<string, mixed>
 */
function billInput(array $overrides = []): array
{
    return ['name' => 'Streaming', 'kind' => 'subscription', 'amount' => '15.49', 'currency' => 'usd', 'repeat' => 'MONTHLY', 'repeat_interval' => 1, 'next_due_on' => '2026-12-10', ...$overrides];
}

test('bills keep exact amounts, an upper-case currency and their repeat rule', function () {
    $this->actingAs($this->owner)->post(route('bills.store'), billInput())->assertSessionHasNoErrors();

    $bill = Bill::query()->sole();

    expect($bill->only('amount', 'currency', 'recurrence_rule'))->toBe(['amount' => '15.49', 'currency' => 'USD', 'recurrence_rule' => 'FREQ=MONTHLY'])
        ->and($bill->next_due_on?->toDateString())->toBe('2026-12-10')
        ->and($bill->household_id)->toBe($this->household->id);
});

test('bill details are validated', function (array $overrides, string $field) {
    $this->actingAs($this->owner)->post(route('bills.store'), billInput($overrides))->assertSessionHasErrors($field);

    expect(Bill::query()->count())->toBe(0);
})->with([
    'three decimals' => [['amount' => '15.499'], 'amount'],
    'negative amount' => [['amount' => '-1'], 'amount'],
    'bad currency' => [['currency' => 'US'], 'currency'],
    'repeating without a due date' => [['next_due_on' => ''], 'next_due_on'],
    'card number in notes' => [['notes' => 'Paid with 4242 4242 4242 4242'], 'notes'],
    'card number as payee' => [['payee' => '5555-5555-5555-4444'], 'payee'],
]);

test('ordinary long numbers like account references are allowed', function () {
    $this->actingAs($this->owner)->post(route('bills.store'), billInput(['notes' => 'Account 1234567890123']))->assertSessionHasNoErrors();
});

test('recording a payment keeps the history and moves a repeating bill to its next due date', function () {
    $bill = billFor(['next_due_on' => '2026-12-01', 'recurrence_rule' => 'FREQ=MONTHLY']);

    $this->actingAs($this->owner)->post(route('bills.payments.store', $bill), ['amount' => '118.20', 'paid_on' => '2026-12-02'])->assertSessionHasNoErrors();

    $payment = BillPayment::query()->sole();

    expect($payment->only('amount', 'currency'))->toBe(['amount' => '118.20', 'currency' => 'USD'])
        ->and($payment->due_on?->toDateString())->toBe('2026-12-01')
        ->and($bill->refresh()->next_due_on?->toDateString())->toBe('2027-01-01');
});

test('a bill paid ahead shows as paid until the due date it covered passes, then shows its next due date', function () {
    $bill = billFor(['next_due_on' => '2026-12-07', 'recurrence_rule' => 'FREQ=MONTHLY']);
    $this->actingAs($this->owner)->post(route('bills.payments.store', $bill), ['amount' => '300', 'paid_on' => '2026-12-03'])->assertSessionHasNoErrors();
    $statusOn = fn () => $this->get(route('bills.index'))->inertiaProps('bills.0');

    expect(collect($statusOn())->only('status', 'paid_for', 'next_due_on')->all())
        ->toBe(['next_due_on' => '2027-01-07', 'paid_for' => '2026-12-07', 'status' => 'paid'])
        ->and($this->get(route('bills.show', $bill))->inertiaProps('bill.status'))->toBe('paid');

    $this->travelTo(CarbonImmutable::parse('2026-12-08 15:00:00 UTC'));

    expect(collect($statusOn())->only('status', 'paid_for')->all())->toBe(['paid_for' => null, 'status' => null]);
});

test('paying a one-off leaves nothing due, and payments cannot be dated ahead', function () {
    $bill = billFor(['recurrence_rule' => null, 'next_due_on' => '2026-12-20']);

    $this->actingAs($this->owner)->post(route('bills.payments.store', $bill), ['amount' => '50', 'paid_on' => '2026-12-04'])->assertSessionHasErrors('paid_on');
    $this->actingAs($this->owner)->post(route('bills.payments.store', $bill), ['amount' => '50', 'paid_on' => '2026-12-03'])->assertSessionHasNoErrors();

    expect($bill->refresh()->next_due_on)->toBeNull();
});

test('a reminder follows the next due date and is cancelled when the bill is', function () {
    $this->actingAs($this->owner)->post(route('bills.store'), billInput(['remind_days_before' => 2]))->assertSessionHasNoErrors();
    $bill = Bill::query()->sole();

    expect(Reminder::query()->sole()->scheduled_at->toIso8601String())->toBe('2026-12-08T15:00:00+00:00');

    $this->actingAs($this->owner)->post(route('bills.payments.store', $bill), ['amount' => '15.49', 'paid_on' => '2026-12-03']);

    expect(Reminder::query()->where('status', ReminderStatus::Pending)->sole()->scheduled_at->toDateString())->toBe('2027-01-08');

    $this->actingAs($this->owner)->put(route('bills.update', $bill), billInput(['next_due_on' => '2027-01-10', 'cancelled' => true]))->assertSessionHasNoErrors();

    expect($bill->refresh()->cancelled_at)->not->toBeNull()
        ->and(Reminder::query()->where('status', ReminderStatus::Pending)->count())->toBe(0);
});

test('the bills page shows monthly totals per currency and flags what is due', function () {
    billFor(['name' => 'Rent', 'amount' => '1500.00', 'next_due_on' => '2026-12-01']);
    billFor(['name' => 'Insurance', 'amount' => '600.00', 'recurrence_rule' => 'FREQ=YEARLY;INTERVAL=1', 'next_due_on' => '2026-12-08']);
    billFor(['name' => 'Gym', 'amount' => '30.00', 'currency' => 'EUR', 'next_due_on' => '2027-01-15']);
    billFor(['name' => 'Old', 'amount' => '99.00'])->forceFill(['cancelled_at' => now()])->save();

    $this->actingAs($this->owner)->get(route('bills.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('bills/index')
            ->has('bills', 3)
            ->where('bills.0.name', 'Rent')
            ->where('bills.0.status', 'overdue')
            ->where('bills.1.status', 'due_soon')
            ->where('bills.2.status', null)
            ->where('monthlyTotals', [['currency' => 'EUR', 'amount' => '30.00'], ['currency' => 'USD', 'amount' => '1550.00']]));
});

test('Today lists active bills due within the week', function () {
    billFor(['name' => 'Water', 'next_due_on' => '2026-12-09']);
    billFor(['name' => 'Later', 'next_due_on' => '2026-12-20']);
    billFor(['name' => 'Cancelled', 'next_due_on' => '2026-12-05'])->forceFill(['cancelled_at' => now()])->save();

    $this->actingAs($this->owner)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('bills', 1)->where('bills.0.name', 'Water'));
});

test('a bill already paid for its due date is not listed on Today, even if the due date was set back after paying', function () {
    $bill = billFor(['name' => 'Car', 'next_due_on' => '2026-12-07', 'recurrence_rule' => 'FREQ=MONTHLY']);
    billFor(['name' => 'Water', 'next_due_on' => '2026-12-09']);
    $this->actingAs($this->owner)->post(route('bills.payments.store', $bill), ['amount' => '300', 'paid_on' => '2026-12-03'])->assertSessionHasNoErrors();
    $bill->refresh()->forceFill(['next_due_on' => '2026-12-07'])->save();

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('bills', 1)->where('bills.0.name', 'Water'));
    expect(collect($this->get(route('bills.show', $bill))->inertiaProps('bill'))->only('next_due_on', 'paid_for', 'status')->all())
        ->toBe(['next_due_on' => '2027-01-07', 'paid_for' => '2026-12-07', 'status' => 'paid']);
});

test('savings goals add up contributions and withdrawals and work out what is needed each month', function () {
    $goal = savingsFor(['target_amount' => '1200.00', 'target_on' => '2027-06-03']);

    $this->actingAs($this->owner)->post(route('savings.contributions.store', $goal), ['amount' => '400.10', 'contributed_on' => '2026-11-01'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('savings.contributions.store', $goal), ['amount' => '-100.05', 'contributed_on' => '2026-12-01'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('savings.contributions.store', $goal), ['amount' => '0.00', 'contributed_on' => '2026-12-01'])->assertSessionHasErrors('amount');

    $this->actingAs($this->owner)->get(route('savings.show', $goal))
        ->assertInertia(fn (Assert $page) => $page
            ->component('savings/show')
            ->where('goal.saved', '300.05')
            ->where('goal.remaining', '899.95')
            ->where('goal.percent', 25)
            ->where('goal.months_left', 6)
            ->where('goal.monthly_needed', '150.00')
            ->has('contributions', 2));
});

test('a goal past its target shows full progress and nothing remaining', function () {
    $goal = savingsFor(['target_amount' => '100.00']);
    $goal->contributions()->create(['amount' => '150.00', 'contributed_on' => '2026-12-01']);

    $this->actingAs($this->owner)->get(route('savings.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('goals.0.percent', 100)
            ->where('goals.0.remaining', '0.00')
            ->where('goals.0.monthly_needed', null));
});

test('another household\'s bills and savings are not found', function (string $method, Closure $route) {
    $this->actingAs(Household::factory()->create()->owner)
        ->{$method}($route(), [...billInput(), 'paid_on' => '2026-12-01', 'target_amount' => '10', 'contributed_on' => '2026-12-01'])
        ->assertNotFound();
})->with([
    ['get', fn () => route('bills.show', billFor())],
    ['put', fn () => route('bills.update', billFor())],
    ['delete', fn () => route('bills.destroy', billFor())],
    ['post', fn () => route('bills.payments.store', billFor())],
    ['delete', fn () => route('bills.payments.destroy', billFor()->payments()->create(['amount' => '1', 'currency' => 'USD', 'paid_on' => '2026-12-01']))],
    ['get', fn () => route('savings.show', savingsFor())],
    ['put', fn () => route('savings.update', savingsFor())],
    ['post', fn () => route('savings.contributions.store', savingsFor())],
    ['delete', fn () => route('savings.contributions.destroy', savingsFor()->contributions()->create(['amount' => '1', 'contributed_on' => '2026-12-01']))],
]);

test('household members can see finances but only the owner can change them', function () {
    $reader = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $reader->id, 'role' => HouseholdRole::Member]);
    $bill = billFor();

    $this->actingAs($reader)->get(route('bills.show', $bill))->assertOk();
    $this->actingAs($reader)->post(route('bills.store'), billInput())->assertForbidden();
    $this->actingAs($reader)->post(route('bills.payments.store', $bill), ['amount' => '1', 'paid_on' => '2026-12-01'])->assertForbidden();
    $this->actingAs($reader)->post(route('savings.store'), ['name' => 'x', 'target_amount' => '10', 'currency' => 'USD'])->assertForbidden();
});
