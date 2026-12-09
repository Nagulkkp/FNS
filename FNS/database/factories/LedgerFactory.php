<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Ledger;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ledger>
 */
class LedgerFactory extends Factory
{
    protected $model = Ledger::class;

    public function definition(): array
    {
        return [
            'ledger_no' => 'LED-' . fake()->unique()->numerify('######'),
            'customer_id' => Customer::factory(),
            'supplier_id' => null,
            'ledger_type' => 'customer',
            'total_amount' => 0,
            'paid_amount' => 0,
            'balance_amount' => 0,
            'remarks' => fake()->optional()->sentence(),
        ];
    }
}
