<?php

namespace Database\Seeders;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();

        Supplier::factory()
            ->count(6)
            ->sequence(fn ($sequence) => ['supplier_code' => 'SUPP-' . str_pad((string) ($sequence->index + 1), 5, '0', STR_PAD_LEFT)])
            ->create(['created_by' => $admin?->id]);
    }
}
