<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Region;
use Illuminate\Database\Seeder;

class IrelandRegionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Customer::AREAS as $county) {
            Region::firstOrCreate(['name' => $county]);
        }
    }
}
