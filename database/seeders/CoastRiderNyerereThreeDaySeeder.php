<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderNyerereThreeDaySeeder extends Seeder
{
    private const COVER = '/images/tours/nyerere-three-day-safari/cover.webp';

    private const GALLERY = [
        ['/images/tours/nyerere-three-day-safari/gallery/hippos.webp', 'Mother hippopotamus and calf in Tanzanian waters', 1],
        ['/images/tours/nyerere-three-day-safari/gallery/river-elephants.webp', 'African elephants playing in a river', 2],
        ['/images/tours/nyerere-three-day-safari/gallery/lion-sighting.webp', 'Guests photographing a lion during a safari', 3],
        ['/images/tours/nyerere-three-day-safari/gallery/giraffe-game-drive.webp', 'Giraffes crossing in front of a safari vehicle', 4],
        ['/images/tours/nyerere-three-day-safari/gallery/lion-cubs.webp', 'Lion cubs resting in golden Tanzanian grass', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->where('slug', 'tanzania-safaris')->firstOrFail();
            $tour = Tour::query()->firstOrNew(['slug' => 'nyerere-three-day-safari'], [
                'tour_category_id' => $category->id,
                'experience_type' => 'safari',
                'currency' => 'USD',
                'private_available' => true,
                'shared_available' => false,
                'large_group_quote' => true,
                'is_published' => true,
                'sort_order' => 99,
            ]);
            $content = [
                'details' => [
                    'title' => '3-Day Nyerere Classic Safari',
                    'excerpt' => 'Combine a Rufiji River boat safari, guided bushwalk and full-day game drive with two full-board nights.',
                    'description' => "Experience Nyerere by foot, boat and safari vehicle. Begin with a guided bushwalk and Rufiji River boat safari, spend the second day on a full game drive, and stay two nights on full board near the park.\n\nReturn flights and Zanzibar hotel transfers are included, with exact activity timing confirmed around flight and park operations.",
                    'duration' => '3 Days / 2 Nights',
                    'location' => 'Nyerere National Park',
                    'price' => 539,
                    'shared_available' => false,
                    'shared_adult_price' => null,
                    'pickup_details' => 'Early Zanzibar hotel pickup, airport transfers and return domestic flights are included. Passport details are required.',
                    'meta_title' => '3-Day Nyerere Classic Safari from Zanzibar | Coast Rider',
                    'meta_description' => 'Explore Nyerere with a bushwalk, Rufiji River boat safari, full-day game drive, flights and two full-board nights.',
                ],
                'highlights' => ['Return flights from Zanzibar', 'Guided bushwalk', 'Rufiji River boat safari', 'Full-day Nyerere game drive', 'Two full-board safari-lodge nights', 'Hippos, crocodiles and river birdlife'],
                'included' => [...['Return domestic flights from Zanzibar', 'Zanzibar hotel pickup, airport transfers and return', 'Safari activities listed in the itinerary', 'Park entrance and aircraft landing fees', 'Meals listed in the itinerary', 'Professional English-speaking driver-guide'], 'Two nights full-board accommodation', 'Boat safari and guided bushwalk'],
                'excluded' => ['Travel insurance', 'Tips and gratuities', 'Personal expenses and premium drinks', 'Room or lodge upgrades not stated in the package'],
                'itinerary' => [['Day 1 · Bushwalk and boat safari', 'Fly to Nyerere, take a guided bushwalk and explore the Rufiji River by boat.'], ['Day 2 · Full-day game drive', 'Spend the day wildlife viewing by safari vehicle.'], ['Day 3 · Breakfast and return', 'Check out, fly to Zanzibar and transfer to your hotel.']],
                'faqs' => [
                    ['What does the starting price cover?', 'The starting price is per adult sharing a room. Single-room, third-adult and child rates are confirmed in the written quote.'],
                    ['Are flights included?', 'Return domestic flights from Zanzibar and the listed hotel and airport transfers are included. We confirm the flight schedule before booking.'],
                ],
            ];
            $tour->fill($content['details'] + ['cover_image_path' => self::COVER])->save();

            $tour->highlights()->delete();
            foreach ($content['highlights'] as $index => $label) {
                $tour->highlights()->create(['label' => $label, 'sort_order' => $index + 1]);
            }

            $tour->inclusions()->delete();
            foreach (['included' => true, 'excluded' => false] as $key => $included) {
                foreach ($content[$key] as $index => $label) {
                    $tour->inclusions()->create(['label' => $label, 'is_included' => $included, 'sort_order' => $index + 1]);
                }
            }

            $tour->itineraryItems()->delete();
            foreach ($content['itinerary'] as $index => [$title, $description]) {
                $tour->itineraryItems()->create(compact('title', 'description') + ['sort_order' => $index + 1]);
            }

            $tour->faqs()->delete();
            foreach ($content['faqs'] as $index => [$question, $answer]) {
                $tour->faqs()->create(compact('question', 'answer') + ['sort_order' => $index + 1]);
            }

            foreach (self::GALLERY as [$path, $alt, $order]) {
                $tour->images()->updateOrCreate(['path' => $path], ['alt_text' => $alt, 'sort_order' => $order]);
            }
        });
    }
}
