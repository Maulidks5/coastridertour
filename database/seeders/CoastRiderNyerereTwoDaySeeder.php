<?php

namespace Database\Seeders;

use App\Models\Tour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderNyerereTwoDaySeeder extends Seeder
{
    private const PHOTOS = '/images/tours/nyerere-three-day-safari/';

    public function run(): void
    {
        DB::transaction(function (): void {
            $tour = Tour::query()
                ->where('slug', 'nyerere-two-day-safari')
                ->where('experience_type', 'safari')
                ->lockForUpdate()
                ->firstOrFail();

            $tour->update([
                'cover_image_path' => self::PHOTOS.'cover.webp',
                'excerpt' => 'Travel by road from central Dar es Salaam for a Rufiji River boat safari, a guided game drive and one night near Nyerere National Park.',
                'description' => "Depart from your confirmed central Dar es Salaam hotel and travel to Nyerere National Park. On the first afternoon, join a boat safari on the Rufiji River and look for hippos, birds and other wildlife along the banks. Spend one night at a standard lodge or camp.\n\nAfter breakfast on day two, explore the park on a guided game drive before returning to Dar es Salaam. Wildlife sightings and routes vary with conditions. Zanzibar flights and Zanzibar-side transfers can be quoted separately.",
                'meta_title' => '2-Day Nyerere Safari from Dar es Salaam | Coast Rider',
                'meta_description' => 'Explore Nyerere National Park on a two-day road safari with a Rufiji River boat trip, a game drive and one night at a lodge or camp.',
            ]);

            foreach ([
                ['river-elephants.webp', 'Elephants beside a river during a Nyerere safari'],
                ['hippos.webp', 'Hippos in the water during a Tanzania safari'],
                ['giraffe-game-drive.webp', 'Giraffe seen during a safari game drive'],
            ] as $index => [$file, $alt]) {
                $tour->images()->updateOrCreate(
                    ['path' => self::PHOTOS.'gallery/'.$file],
                    ['alt_text' => $alt, 'sort_order' => $index + 1],
                );
            }
        });
    }
}
