<?php

namespace Database\Factories;

use App\Domains\Finance\Enums\BillKind;
use App\Domains\Finance\Models\Bill;
use App\Domains\Identity\Models\Household;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bill>
 */
class BillFactory extends Factory
{
    protected $model = Bill::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'name' => 'Electricity',
            'kind' => BillKind::Bill,
            'amount' => '120.00',
            'currency' => 'USD',
            'recurrence_rule' => 'FREQ=MONTHLY;INTERVAL=1',
            'next_due_on' => '2026-12-15',
        ];
    }
}
