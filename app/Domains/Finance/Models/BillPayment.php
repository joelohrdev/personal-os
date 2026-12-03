<?php

namespace App\Domains\Finance\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A payment the household recorded against a bill. History only; nothing is sent anywhere.
 *
 * @property int $id
 * @property int $bill_id
 * @property numeric-string $amount
 * @property string $currency
 * @property Carbon $paid_on
 * @property Carbon|null $due_on
 * @property string|null $notes
 * @property int|null $recorded_by
 * @property-read Bill $bill
 */
#[Fillable(['amount', 'currency', 'paid_on', 'due_on', 'notes', 'recorded_by'])]
class BillPayment extends Model
{
    /**
     * @return BelongsTo<Bill, $this>
     */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_on' => 'date:Y-m-d',
            'due_on' => 'date:Y-m-d',
        ];
    }
}
