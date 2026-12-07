<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CoastRiderKilimanjaroSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CoastRiderKilimanjaroDayHikeSeeder::class,
            CoastRiderMaranguSeeder::class,
            CoastRiderMachameSeeder::class,
            CoastRiderLemoshoSeeder::class,
        ]);
    }
}
