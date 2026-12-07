<?php

namespace Database\Seeders;

use App\Models\Tour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderSunsetDhowSeeder extends Seeder
{
    private const PHOTOS = '/images/tours/private-sunset-dinner-cruise/';

    public function run(): void
    {
        DB::transaction(function (): void {
            $tour = Tour::query()->where('slug', 'sunset-dhow-cruise')->lockForUpdate()->firstOrFail();
            $tour->update([
                'title' => 'Zanzibar Sunset Dhow Cruise',
                'excerpt' => 'Sail along the Zanzibar coast aboard a traditional dhow as the evening light changes over the Indian Ocean.',
                'description' => "Meet the local crew at the confirmed departure point, then board a traditional dhow for a two-hour evening sail along the Zanzibar coast. Enjoy views of the shoreline and the changing light over the Indian Ocean.\n\nThe crew confirms the route and departure time around sunset. Cloud cover, wind and sea conditions affect visibility and may change the route or timing.",
                'pickup_details' => 'Confirm the departure point and meeting time with our team. If you need a hotel transfer, share your hotel name when enquiring so we can confirm availability and cost.',
                'meta_title' => 'Zanzibar Sunset Dhow Cruise | Coast Rider',
                'meta_description' => 'Sail the Zanzibar coast on a traditional dhow with a local crew on a two-hour evening cruise around sunset.',
                'cover_image_path' => self::PHOTOS.'cover.webp',
            ]);

            $tour->itineraryItems()->delete();
            foreach ([
                ['Meet the crew', 'Arrive at the confirmed departure point and board after the crew’s safety briefing.'],
                ['Sail along the coast', 'Enjoy the ocean and shoreline views as the crew follows a route suited to the evening conditions.'],
                ['Return to shore', 'Return to the departure point at the end of the cruise.'],
            ] as $index => [$title, $description]) {
                $tour->itineraryItems()->create([
                    'title' => $title,
                    'description' => $description,
                    'sort_order' => $index + 1,
                ]);
            }

            foreach ([
                ['dhow-sunset.webp', 'Traditional dhow on a Zanzibar beach at sunset'],
                ['ocean-horizon.webp', 'Boats on the Zanzibar horizon at sunset'],
                ['sunset-sailing.webp', 'Traditional dhow sailing at sunset in Zanzibar'],
            ] as $index => [$file, $alt]) {
                $tour->images()->updateOrCreate(
                    ['path' => self::PHOTOS.'gallery/'.$file],
                    ['alt_text' => $alt, 'sort_order' => $index + 1],
                );
            }
        });
    }
}
