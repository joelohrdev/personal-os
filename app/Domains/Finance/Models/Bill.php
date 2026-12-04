<?php

namespace App\Domains\Finance\Models;

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Finance\Enums\BillKind;
use App\Domains\Finance\Support\Money;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Database\Factories\BillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A recurring or one-off amount the household pays: a bill, a subscription or a renewal.
 * Tracked by hand. The app never connects to a bank or initiates a payment.
 *
 * @property int $id
 * @property int $household_id
 * @property string $name
 * @property BillKind $kind
 * @property numeric-string $amount
 * @property string $currency
 * @property string|null $recurrence_rule
 * @property Carbon|null $next_due_on
 * @property int $remind_days_before
 * @property bool $autopay
 * @property string|null $payee
 * @property string|null $notes
 * @property Carbon|null $cancelled_at
 */
#[Fillable(['name', 'kind', 'amount', 'currency', 'recurrence_rule', 'next_due_on', 'remind_days_before', 'autopay', 'payee', 'notes'])]
#[UseFactory(BillFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class Bill extends Model
{
    /** @use HasFactory<BillFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @return HasMany<BillPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(BillPayment::class);
    }

    public function rule(): ?RecurrenceRule
    {
        return $this->recurrence_rule === null ? null : RecurrenceRule::parse($this->recurrence_rule);
    }

    /**
     * The latest due date a recorded payment covered. Needs withMax('payments', 'due_on') or
     * loadMax('payments', 'due_on') first.
     */
    public function lastPaidDueOn(): ?string
    {
        $value = $this->getAttribute('payments_max_due_on');

        return is_string($value) ? substr($value, 0, 10) : null;
    }

    /**
     * The next date still to pay. Normally the stored next due date, but when a payment already
     * covers that date (say the due date was edited back after paying), the one after it.
     */
    public function unpaidDueOn(): ?string
    {
        $dueOn = $this->next_due_on?->toDateString();
        $paidDueOn = $this->lastPaidDueOn();

        if ($dueOn === null || $paidDueOn === null || $paidDueOn < $dueOn) {
            return $dueOn;
        }

        return $this->rule()?->oneIntervalAfter($paidDueOn);
    }

    /**
     * Average monthly cost, or null for a one-off.
     *
     * @return numeric-string|null
     */
    public function monthlyCost(): ?string
    {
        $rule = $this->rule();

        return $rule === null ? null : Money::monthly($this->amount, $rule);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => BillKind::class,
            'amount' => 'decimal:2',
            'next_due_on' => 'date:Y-m-d',
            'remind_days_before' => 'integer',
            'autopay' => 'boolean',
            'cancelled_at' => 'datetime',
        ];
    }
}
