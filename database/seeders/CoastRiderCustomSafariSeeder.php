<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderCustomSafariSeeder extends Seeder
{
    private const COVER = '/images/tours/custom-tanzania-safari/cover.webp';

    private const GALLERY = [
        ['/images/tours/custom-tanzania-safari/gallery/private-game-drive.webp', 'Private safari vehicles overlooking Ngorongoro Crater', 1],
        ['/images/tours/custom-tanzania-safari/gallery/safari-lodge.webp', 'Traveller relaxing at a safari lodge in Arusha', 2],
        ['/images/tours/custom-tanzania-safari/gallery/tanzania-leopard.webp', 'Leopard resting on a tree during a Tanzania safari', 3],
        ['/images/tours/custom-tanzania-safari/gallery/kilimanjaro-elephant.webp', 'African elephant with Mount Kilimanjaro in the distance', 4],
        ['/images/tours/custom-tanzania-safari/gallery/ngorongoro-hyenas.webp', 'Spotted hyenas in Ngorongoro Crater', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->where('slug', 'tanzania-safaris')->firstOrFail();
            $tour = Tour::query()->firstOrNew(['slug' => 'custom-tanzania-safari'], [
                'tour_category_id' => $category->id,
                'experience_type' => 'safari',
                'price' => 0,
                'currency' => 'USD',
                'private_available' => true,
                'shared_available' => false,
                'large_group_quote' => true,
                'is_published' => true,
                'sort_order' => 100,
            ]);
            $content = [
                'details' => [
                    'title' => 'Custom Tanzania Safari',
                    'excerpt' => 'Choose your parks, travel dates, pace and comfort level, and receive one clear safari itinerary built for your group.',
                    'description' => "Create a Tanzania safari around what matters to you instead of adapting to a fixed package. Tell us your dates, group size, arrival point, preferred parks, accommodation style and special interests such as photography, family travel or a Zanzibar extension.\n\nWe respond with a practical route and itemised proposal. Your booking is confirmed only after you approve the final itinerary, accommodation, transport, inclusions and price. Wildlife sightings, migration locations and weather remain outside any operator’s control.",
                    'duration' => 'Your Choice',
                    'location' => 'Tanzania',
                    'pickup_details' => 'Pickup and drop-off are designed around your international or domestic flights, hotel and chosen route. Exact details appear in the confirmed itinerary.',
                    'meta_title' => 'Custom Tanzania Safari Itinerary | Coast Rider Tour',
                    'meta_description' => 'Request a tailor-made Tanzania safari based on your dates, parks, group, comfort level and Zanzibar connections, with one clear final quote.',
                ],
                'highlights' => ['Route designed for your group', 'Choice of parks and duration', 'Value, comfort or premium stays', 'Zanzibar and airport connections'],
                'included' => ['Personal itinerary planning and one clear confirmed quote', 'Private vehicle and professional driver-guide when stated', 'Accommodation, meals and park fees listed in your proposal', 'Airport, hotel, boat or airstrip transfers specifically confirmed', 'Drinking water during included road game drives'],
                'itinerary' => [
                    ['1 · Share your trip', 'Send your dates, number and ages of travellers, arrival point, preferred duration, budget range and must-see experiences.'],
                    ['2 · Receive a practical route', 'We check travel time, availability and seasonal conditions, then recommend suitable parks, transport and accommodation.'],
                    ['3 · Refine the proposal', 'Review the daily itinerary, inclusions and total price and request reasonable changes before confirmation.'],
                    ['4 · Confirm your safari', 'Approve the final plan and payment terms; we then secure the stated services and send your confirmation documents.'],
                ],
                'faqs' => [
                    ['What information should I send?', 'Send travel dates, group size and ages, arrival and departure points, desired safari length, accommodation level and any priority parks or animals.'],
                    ['How quickly will I receive a quote?', 'We aim to respond promptly, but a detailed proposal can take longer when flights or several lodges must be checked.'],
                    ['Can you combine safari and Zanzibar?', 'Yes. We can connect a mainland safari with Zanzibar flights, transfers and island experiences.'],
                    ['Is the first displayed amount the final price?', 'No fixed amount applies to a custom safari. The final written quote depends on your dates, party, route, accommodation and live availability.'],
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
