<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CoastRiderZanzibarToursSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CoastRiderSafariBlueSeeder::class,
            CoastRiderMnembaSeeder::class,
            CoastRiderPrisonIslandSeeder::class,
            CoastRiderNakupendaSeeder::class,
            CoastRiderStoneTownSeeder::class,
            CoastRiderSpiceFarmSeeder::class,
            CoastRiderJozaniSeeder::class,
            CoastRiderSunsetDhowSeeder::class,
            CoastRiderPrisonNakupendaSeeder::class,
            CoastRiderSpicePrisonStoneTownSeeder::class,
            CoastRiderNungwiSunsetSeeder::class,
            CoastRiderSpiceJozaniSeeder::class,
            CoastRiderStoneTownSpiceSeeder::class,
            CoastRiderStoneTownPrisonSeeder::class,
            CoastRiderSunsetDinnerSeeder::class,
            CoastRiderDesignYourDaySeeder::class,
        ]);
    }
}
