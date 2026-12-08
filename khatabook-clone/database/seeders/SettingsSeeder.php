<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        Setting::updateOrCreate(['id' => 1], [
            'company_name' => 'Khatabook Clone',
            'company_phone' => '+91 98765 43210',
            'company_email' => 'support@khatabookclone.test',
            'company_address' => '12 Market Road, New Delhi, India',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
        ]);
    }
}
