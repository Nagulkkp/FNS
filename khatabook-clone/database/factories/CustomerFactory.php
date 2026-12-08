<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'customer_code' => 'CUST-' . fake()->unique()->numerify('#####'),
            'name' => fake()->name(),
            'phone' => fake()->numerify('98########'),
            'email' => fake()->optional()->safeEmail(),
            'address' => fake()->optional()->address(),
            'opening_balance' => 0,
            'current_balance' => 0,
            'status' => 'active',
        ];
    }
}
