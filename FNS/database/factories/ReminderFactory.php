<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Reminder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reminder>
 */
class ReminderFactory extends Factory
{
    protected $model = Reminder::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'message' => fake()->sentence(),
            'reminder_date' => fake()->dateTimeBetween('-1 week', '+2 weeks')->format('Y-m-d'),
            'status' => 'pending',
        ];
    }
}
