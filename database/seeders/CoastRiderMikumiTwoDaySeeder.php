<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderMikumiTwoDaySeeder extends Seeder
{
    private const COVER = '/images/tours/mikumi-two-day-safari/cover.webp';

    private const GALLERY = [
        ['/images/tours/mikumi-two-day-safari/gallery/mikumi-giraffe.webp', 'Giraffe standing in Mikumi National Park', 1],
        ['/images/tours/mikumi-two-day-safari/gallery/mikumi-zebras.webp', 'Zebra herd grazing in Mikumi National Park', 2],
        ['/images/tours/mikumi-two-day-safari/gallery/game-drive.webp', 'Safari vehicles travelling on a Tanzanian dirt road', 3],
        ['/images/tours/mikumi-two-day-safari/gallery/safari-guests.webp', 'Travellers enjoying a guided safari in Tanzania', 4],
        ['/images/tours/mikumi-two-day-safari/gallery/safari-lodge.webp', 'Safari lodge surrounded by vegetation in Tanzania', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->where('slug', 'tanzania-safaris')->firstOrFail();
            $tour = Tour::query()->firstOrNew(['slug' => 'mikumi-two-day-safari'], [
                'tour_category_id' => $category->id,
                'experience_type' => 'safari',
                'price' => 0,
                'currency' => 'USD',
                'private_available' => true,
                'shared_available' => false,
                'large_group_quote' => true,
                'is_published' => true,
                'sort_order' => 98,
            ]);
            $content = [
                'details' => [
                    'title' => '2-Day Mikumi Safari',
                    'excerpt' => 'Enjoy two unhurried Mikumi game drives and an overnight stay, with more time to follow wildlife than a same-day safari allows.',
                    'description' => "Spend two days exploring Mikumi National Park with a private driver-guide and an overnight stay near the park. The extra time creates a more relaxed pace and gives you both afternoon and morning wildlife-viewing opportunities.\n\nWe build the package around your starting point, preferred accommodation level and available domestic transport. The confirmed quote clearly lists flights or road transfers, lodging, meals and park fees.",
                    'duration' => '2 Days / 1 Night',
                    'location' => 'Mikumi National Park',
                    'pickup_details' => 'Start from Zanzibar or Dar es Salaam. Hotel, airport and park transfers are arranged according to the transport option and accommodation shown in your final itinerary.',
                    'meta_title' => '2-Day Mikumi Safari from Zanzibar | Coast Rider Tour',
                    'meta_description' => 'Request a private two-day Mikumi safari with two game-drive periods, one overnight stay, park fees, meals and transfers clearly itemised.',
                ],
                'highlights' => ['Afternoon and morning game drives', 'One-night safari stay', 'Private vehicle and driver-guide', 'Flexible departure from Zanzibar or Dar'],
                'included' => ['Transfers and domestic transport listed in your quote', 'One night in the confirmed lodge or camp', 'Private 4x4 safari vehicle and professional driver-guide', 'Applicable Mikumi park fees for the confirmed visit', 'Meals and drinking water listed in your itinerary'],
                'itinerary' => [
                    ['Day 1 · Travel and first game drive', 'Travel to Mikumi, meet your guide and begin an afternoon game drive before dinner and overnight at the confirmed property.'],
                    ['Day 2 · Morning game drive and return', 'Explore during the cooler morning hours, stop for the included meal and transfer back according to your flight or road plan.'],
                ],
                'faqs' => [
                    ['Why choose two days instead of one?', 'The overnight plan offers a gentler pace and two separate wildlife-viewing periods, including the cooler morning hours.'],
                    ['What type of accommodation is included?', 'Accommodation depends on your chosen comfort level and availability. The property and room basis appear in the quote before payment.'],
                    ['Are all meals included?', 'Only meals listed in the confirmed itinerary are included. We state the exact meal plan with the accommodation.'],
                    ['Can the safari start in Zanzibar?', 'Yes. We can include domestic flights and Zanzibar transfers, subject to schedule and seat availability.'],
                ],
            ];
            $tour->fill($content['details'] + ['cover_image_path' => self::COVER])->save();

            $tour->highlights()->delete();
            foreach ($content['highlights'] as $index => $label) {
                $tour->highlights()->create(['label' => $label, 'sort_order' => $index + 1]);
            }

            $tour->inclusions()->delete();
            foreach ($content['included'] as $index => $label) {
                $tour->inclusions()->create(['label' => $label, 'is_included' => true, 'sort_order' => $index + 1]);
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
