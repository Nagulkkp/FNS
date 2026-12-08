<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition(): array
    {
        return [
            'supplier_code' => 'SUPP-' . fake()->unique()->numerify('#####'),
            'name' => fake()->company(),
            'phone' => fake()->numerify('98########'),
            'email' => fake()->optional()->companyEmail(),
            'address' => fake()->optional()->address(),
            'opening_balance' => 0,
            'current_balance' => 0,
            'status' => 'active',
        ];
    }
}
