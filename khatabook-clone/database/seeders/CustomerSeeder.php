<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();

        Customer::factory()
            ->count(12)
            ->sequence(fn ($sequence) => ['customer_code' => 'CUST-' . str_pad((string) ($sequence->index + 1), 5, '0', STR_PAD_LEFT)])
            ->create(['created_by' => $admin?->id]);
    }
}
