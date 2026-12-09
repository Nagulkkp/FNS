<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@khatabook.test'],
            [
                'name' => 'Admin User',
                'phone' => '9876500001',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@khatabook.test'],
            [
                'name' => 'Staff User',
                'phone' => '9876500002',
                'password' => Hash::make('password'),
                'role' => 'staff',
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        );
    }
}
