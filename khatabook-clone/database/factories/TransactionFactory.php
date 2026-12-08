<?php

namespace Database\Factories;

use App\Models\Ledger;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'transaction_no' => 'TXN-' . fake()->unique()->numerify('########'),
            'ledger_id' => Ledger::factory(),
            'transaction_type' => fake()->randomElement(['credit', 'debit', 'payment']),
            'amount' => fake()->randomFloat(2, 100, 10000),
            'payment_method' => fake()->randomElement(['cash', 'upi', 'bank', 'card', 'cheque']),
            'transaction_date' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'note' => fake()->optional()->sentence(),
        ];
    }
}
