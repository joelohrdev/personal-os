<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Models\Bill;
use App\Domains\Finance\Models\BillPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Record that a bill was paid. A repeating bill moves on to its next due date; a one-off
 * has nothing left due. Recording only: no money moves.
 */
class RecordBillPayment
{
    public function __construct(private ScheduleBillReminders $reminders) {}

    /**
     * @param  array{amount: string, paid_on: string, notes?: string|null}  $details
     */
    public function handle(Bill $bill, User $user, array $details): BillPayment
    {
        $payment = DB::transaction(function () use ($bill, $user, $details): BillPayment {
            $dueOn = $bill->next_due_on?->toDateString();

            $payment = $bill->payments()->create([
                'amount' => $details['amount'],
                'currency' => $bill->currency,
                'paid_on' => $details['paid_on'],
                'due_on' => $dueOn,
                'notes' => $details['notes'] ?? null,
                'recorded_by' => $user->id,
            ]);

            if ($dueOn !== null) {
                $bill->forceFill(['next_due_on' => $bill->rule()?->oneIntervalAfter($dueOn)])->save();
            }

            return $payment;
        });

        $this->reminders->handle($bill);

        return $payment;
    }
}
