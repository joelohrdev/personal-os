<?php

namespace App\Domains\Finance\Http\Controllers;

use App\Domains\Finance\Actions\RecordBillPayment;
use App\Domains\Finance\Actions\ScheduleBillReminders;
use App\Domains\Finance\Enums\BillKind;
use App\Domains\Finance\Http\Requests\BillPaymentRequest;
use App\Domains\Finance\Http\Requests\BillRequest;
use App\Domains\Finance\Models\Bill;
use App\Domains\Finance\Models\BillPayment;
use App\Domains\Finance\Support\Money;
use App\Domains\Identity\Models\Household;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BillController extends Controller
{
    /** Bills due within this many days count as due soon. */
    public const int DUE_SOON_DAYS = 7;

    public function index(Request $request): Response
    {
        $household = $this->household($request);
        $today = $request->user()->localDate();
        $showCancelled = $request->boolean('cancelled');
        $active = Bill::query()->forHousehold($household)->active()->get();

        return Inertia::render('bills/index', [
            'today' => $today,
            'showCancelled' => $showCancelled,
            'bills' => Bill::query()->forHousehold($household)
                ->when(! $showCancelled, fn (Builder $query) => $query->whereNull('cancelled_at'))
                ->orderByRaw('cancelled_at is not null')->orderByRaw('next_due_on is null')->orderBy('next_due_on')->orderBy('name')
                ->withMax('payments', 'due_on')
                ->get()
                ->map(fn (Bill $bill): array => self::present($bill, $today)),
            'monthlyTotals' => $active
                ->filter(fn (Bill $bill): bool => $bill->rule() !== null)
                ->groupBy('currency')
                ->map(fn ($bills, string $currency): array => [
                    'currency' => $currency,
                    'amount' => Money::sum(array_values(array_filter($bills->map(fn (Bill $bill): ?string => $bill->monthlyCost())->all()))),
                ])
                ->sortKeys()
                ->values(),
            'billKinds' => array_column(BillKind::cases(), 'value'),
            'defaultCurrency' => self::defaultCurrency($household),
            'canManage' => $request->user()->can('create', Bill::class),
        ]);
    }

    public function store(BillRequest $request, ScheduleBillReminders $reminders): RedirectResponse
    {
        $bill = new Bill($request->billAttributes());
        $bill->household_id = $request->household()->id;
        $bill->save();
        $reminders->handle($bill);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Bill added.')]);

        return back();
    }

    public function show(Request $request, Bill $bill): Response
    {
        Gate::authorize('view', $bill);

        $today = $request->user()->localDate();

        return Inertia::render('bills/show', [
            'today' => $today,
            'bill' => self::present($bill->loadMax('payments', 'due_on'), $today),
            'payments' => $bill->payments()->latest('paid_on')->latest('id')->limit(100)
                ->get(['id', 'amount', 'currency', 'paid_on', 'due_on', 'notes']),
            'billKinds' => array_column(BillKind::cases(), 'value'),
            'canManage' => $request->user()->can('update', $bill),
        ]);
    }

    public function update(BillRequest $request, Bill $bill, ScheduleBillReminders $reminders): RedirectResponse
    {
        $bill->fill($request->billAttributes());
        $bill->forceFill(['cancelled_at' => $request->boolean('cancelled') ? ($bill->cancelled_at ?? now()) : null])->save();
        $reminders->handle($bill);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return back();
    }

    public function destroy(Bill $bill, ScheduleBillReminders $reminders): RedirectResponse
    {
        Gate::authorize('delete', $bill);

        $reminders->cancelPending($bill);
        $bill->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Bill deleted.')]);

        return to_route('bills.index');
    }

    public function storePayment(BillPaymentRequest $request, Bill $bill, RecordBillPayment $recordPayment): RedirectResponse
    {
        /** @var array{amount: string, paid_on: string, notes?: string|null} $details */
        $details = $request->validated();
        $recordPayment->handle($bill, $request->user(), $details);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment recorded.')]);

        return back();
    }

    /**
     * Removes a mistaken entry. The bill's next due date is left as it is.
     */
    public function destroyPayment(BillPayment $payment): RedirectResponse
    {
        Gate::authorize('update', $payment->bill);

        $payment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment removed.')]);

        return back();
    }

    /**
     * A bill paid for a due date still to come shows as paid until that date passes, then
     * shows its next due date. Expects the latest paid due date loaded with withMax/loadMax.
     *
     * @return array<string, mixed>
     */
    public static function present(Bill $bill, string $today): array
    {
        $rule = $bill->rule();
        $dueOn = $bill->next_due_on?->toDateString();
        $latestPaidDueOn = $bill->getAttribute('payments_max_due_on');
        $paidFor = is_string($latestPaidDueOn) && substr($latestPaidDueOn, 0, 10) >= $today ? substr($latestPaidDueOn, 0, 10) : null;

        return [
            ...$bill->only('id', 'name', 'kind', 'amount', 'currency', 'remind_days_before', 'autopay', 'payee', 'notes'),
            'repeat' => $rule?->frequency->value,
            'repeat_interval' => $rule?->interval,
            'next_due_on' => $dueOn,
            'cancelled' => $bill->cancelled_at !== null,
            'monthly_cost' => $bill->monthlyCost(),
            'paid_for' => $bill->cancelled_at === null ? $paidFor : null,
            'status' => match (true) {
                $bill->cancelled_at !== null => null,
                $paidFor !== null => 'paid',
                $dueOn === null => null,
                $dueOn < $today => 'overdue',
                $dueOn <= CarbonImmutable::parse($today)->addDays(self::DUE_SOON_DAYS)->toDateString() => 'due_soon',
                default => null,
            },
        ];
    }

    /**
     * The currency the household used most recently, so new entries start with it.
     */
    public static function defaultCurrency(Household $household): string
    {
        return Bill::query()->forHousehold($household)->latest('id')->value('currency') ?? 'USD';
    }
}
