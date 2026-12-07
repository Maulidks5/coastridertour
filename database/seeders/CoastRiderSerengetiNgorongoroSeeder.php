<?php

namespace Database\Seeders;

use App\Models\Tour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderSerengetiNgorongoroSeeder extends Seeder
{
    private const PHOTOS = '/images/tours/serengeti-ngorongoro-safari/';

    public function run(): void
    {
        DB::transaction(function (): void {
            $tour = Tour::query()
                ->where('slug', 'serengeti-ngorongoro-four-day-safari')
                ->where('experience_type', 'safari')
                ->lockForUpdate()
                ->firstOrFail();

            $tour->update([
                'cover_image_path' => self::PHOTOS.'cover.webp',
                'excerpt' => 'Explore Central Serengeti and Ngorongoro Crater on a four-day private road safari from Arusha.',
                'description' => "Leave Arusha early for Central Serengeti, where your driver-guide follows wildlife activity on afternoon and morning game drives. Spend a full day in the park before a final Serengeti drive and an overnight stay near the Ngorongoro highlands.\n\nOn day four, descend into Ngorongoro Crater for a guided game drive and picnic lunch before returning to Arusha. The package includes a private safari 4x4, three nights of mid-range accommodation and meals listed in the itinerary. Wildlife sightings and routes vary with park conditions.",
                'meta_title' => '4-Day Serengeti & Ngorongoro Safari | Coast Rider',
                'meta_description' => 'Explore Serengeti and Ngorongoro Crater on a private four-day safari from Arusha with a driver-guide and three nights of accommodation.',
            ]);

            foreach ([
                ['ngorongoro-crater.webp', 'Panoramic view of Ngorongoro Crater in Tanzania'],
                ['crater-game-drive.webp', 'Safari vehicles on a dusty road in Ngorongoro Crater'],
                ['serengeti-lion.webp', 'Male lion resting in the Serengeti savanna'],
                ['serengeti-elephants.webp', 'African elephants grazing in the Serengeti landscape'],
                ['serengeti-cheetah.webp', 'Cheetah in the golden grasslands of Serengeti National Park'],
            ] as $index => [$file, $alt]) {
                $tour->images()->updateOrCreate(
                    ['path' => self::PHOTOS.'gallery/'.$file],
                    ['alt_text' => $alt, 'sort_order' => $index + 1],
                );
            }
        });
    }
}
