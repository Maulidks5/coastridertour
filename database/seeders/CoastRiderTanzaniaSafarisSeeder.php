<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CoastRiderTanzaniaSafarisSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CoastRiderMikumiDaySeeder::class,
            CoastRiderMikumiFlyInSeeder::class,
            CoastRiderMikumiTwoDaySeeder::class,
            CoastRiderNyerereTwoDaySeeder::class,
            CoastRiderNorthernCircuitSeeder::class,
            CoastRiderTarangireDaySeeder::class,
            CoastRiderNgorongoroDaySeeder::class,
            CoastRiderSerengetiNgorongoroSeeder::class,
            CoastRiderNyerereThreeDaySeeder::class,
            CoastRiderNyerereFlyInSeeder::class,
            CoastRiderNyerereOneDriveSeeder::class,
            CoastRiderNyerereTwoDrivesSeeder::class,
            CoastRiderNyerereHotSpringsSeeder::class,
            CoastRiderNyerereExtendedSeeder::class,
            CoastRiderCustomSafariSeeder::class,
        ]);
    }
}
