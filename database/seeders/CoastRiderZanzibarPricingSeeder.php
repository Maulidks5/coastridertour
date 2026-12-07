<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderZanzibarPricingSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call([
                CoastRiderSafariBluePricingSeeder::class,
                CoastRiderMnembaPricingSeeder::class,
                CoastRiderPrisonIslandPricingSeeder::class,
                CoastRiderNakupendaPricingSeeder::class,
                CoastRiderStoneTownPricingSeeder::class,
                CoastRiderSpiceFarmPricingSeeder::class,
                CoastRiderJozaniPricingSeeder::class,
                CoastRiderNungwiSunsetPricingSeeder::class,
                CoastRiderPrisonNakupendaPricingSeeder::class,
                CoastRiderSpicePrisonStoneTownPricingSeeder::class,
                CoastRiderSpiceJozaniPricingSeeder::class,
                CoastRiderStoneTownSpicePricingSeeder::class,
                CoastRiderStoneTownPrisonPricingSeeder::class,
                CoastRiderSunsetDinnerPricingSeeder::class,
                CoastRiderDesignYourDayPricingSeeder::class,
            ]);
        });
    }
}
