<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Reminder;
use App\Models\Supplier;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    public function run(TransactionService $service): void
    {
        $admin = User::where('role', 'admin')->first();
        $methods = ['cash', 'upi', 'bank', 'card', 'cheque'];

        foreach (Customer::all() as $customer) {
            // A credit (goods given) plus some partial payments.
            $service->record([
                'ledger_type' => 'customer',
                'customer_id' => $customer->id,
                'transaction_type' => 'credit',
                'amount' => fake()->randomFloat(2, 2000, 12000),
                'payment_method' => 'cash',
                'transaction_date' => fake()->dateTimeBetween('-3 months', '-1 month')->format('Y-m-d'),
                'note' => 'Goods sold on credit',
                'created_by' => $admin?->id,
            ]);

            foreach (range(1, rand(1, 3)) as $i) {
                $service->record([
                    'ledger_type' => 'customer',
                    'customer_id' => $customer->id,
                    'transaction_type' => 'payment',
                    'amount' => fake()->randomFloat(2, 500, 3000),
                    'payment_method' => fake()->randomElement($methods),
                    'transaction_date' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
                    'note' => 'Payment received',
                    'created_by' => $admin?->id,
                ]);
            }
        }

        foreach (Supplier::all() as $supplier) {
            $service->record([
                'ledger_type' => 'supplier',
                'supplier_id' => $supplier->id,
                'transaction_type' => 'credit',
                'amount' => fake()->randomFloat(2, 3000, 15000),
                'payment_method' => 'bank',
                'transaction_date' => fake()->dateTimeBetween('-2 months', '-1 week')->format('Y-m-d'),
                'note' => 'Stock purchased',
                'created_by' => $admin?->id,
            ]);

            $service->record([
                'ledger_type' => 'supplier',
                'supplier_id' => $supplier->id,
                'transaction_type' => 'payment',
                'amount' => fake()->randomFloat(2, 1000, 5000),
                'payment_method' => fake()->randomElement($methods),
                'transaction_date' => fake()->dateTimeBetween('-1 week', 'now')->format('Y-m-d'),
                'note' => 'Paid to supplier',
                'created_by' => $admin?->id,
            ]);
        }

        // A handful of reminders for customers with outstanding balances.
        Customer::where('current_balance', '>', 0)->take(5)->get()->each(function ($customer) use ($admin) {
            Reminder::create([
                'customer_id' => $customer->id,
                'message' => 'Friendly reminder to clear your pending dues.',
                'reminder_date' => fake()->dateTimeBetween('-3 days', '+7 days')->format('Y-m-d'),
                'status' => 'pending',
                'created_by' => $admin?->id,
            ]);
        });
    }
}
