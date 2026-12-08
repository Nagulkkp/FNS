<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;

class AreaSeeder extends Seeder
{
    // Initial area codes — user will fill in name/location later
    private array $codes = [
        'O', 'VV', 'VV W', 'OT', 'MS', 'VS', 'AM', 'AM1', 'AM2',
        'AMS', 'YP', 'YP1', 'YP2', 'YP3', 'PVP',
    ];

    public function run(): void
    {
        foreach ($this->codes as $i => $code) {
            Area::firstOrCreate(['code' => $code], ['sort_order' => $i + 1]);
        }
    }
}
