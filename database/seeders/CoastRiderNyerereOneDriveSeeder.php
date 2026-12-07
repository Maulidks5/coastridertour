<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderNyerereOneDriveSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->where('slug', 'tanzania-safaris')->firstOrFail();
            $tour = Tour::query()->firstOrNew(['slug' => 'nyerere-two-day-one-drive']);
            $package = [
                'title' => '2-Day Nyerere Safari · One Game Drive',
                'excerpt' => 'Combine a Nyerere game drive with one full-board night near the park and return flights from Zanzibar.',
                'description' => "Fly from Zanzibar to Nyerere for a guided game drive with a bush break and hot picnic lunch. Spend one night on full board at the confirmed safari lodge, then return to Zanzibar after breakfast on day two.\n\nThe final lodge, room type and flight schedule are reconfirmed before payment.",
                'pickup' => 'Zanzibar hotel pickup, airport transfers and return flights are included. Passport details are required for every traveller.',
                'meta_title' => '2-Day Nyerere Safari with One Game Drive | Coast Rider', 'meta_description' => 'Fly from Zanzibar for one Nyerere game drive, hot bush lunch and one full-board safari-lodge night.',
                'highlights' => ['Return flights from Zanzibar', 'Guided Nyerere game drive', 'Hot picnic lunch in the bush', 'One full-board safari-lodge night', 'Open 4WD safari vehicle'],
                'included' => [...['Return domestic flights from Zanzibar', 'Zanzibar hotel pickup, airport transfers and return', 'Safari activities listed in the itinerary', 'Park entrance and aircraft landing fees', 'Meals listed in the itinerary', 'Professional English-speaking driver-guide'], 'One night full-board accommodation'], 'excluded' => ['Travel insurance', 'Tips and gratuities', 'Personal expenses and premium drinks', 'Room or lodge upgrades not stated in the package'],
                'itinerary' => [['Day 1 · Flight and game drive', 'Fly from Zanzibar, enjoy the guided game drive and hot picnic lunch, then check in for a full-board overnight.'], ['Day 2 · Breakfast and return', 'Check out after breakfast, fly to Zanzibar and transfer to your hotel.']],
            ];

            $tour->fill([
                'tour_category_id' => $category->id,
                'experience_type' => 'safari',
                'title' => $package['title'],
                'excerpt' => $package['excerpt'],
                'description' => $package['description'],
                'duration' => '2 Days / 1 Night',
                'location' => 'Nyerere National Park',
                'price' => 417,
                'currency' => 'USD',
                'shared_available' => false,
                'private_available' => true,
                'cover_image_path' => '/images/tours/nyerere-three-day-safari/cover.webp',
                'pickup_details' => $package['pickup'],
                'meta_title' => $package['meta_title'],
                'meta_description' => $package['meta_description'],
                'is_published' => true,
                'sort_order' => 4,
            ])->save();

            $tour->highlights()->delete();
            foreach ($package['highlights'] as $index => $label) {
                $tour->highlights()->create(['label' => $label, 'sort_order' => $index + 1]);
            }

            $tour->inclusions()->delete();
            foreach (['included' => true, 'excluded' => false] as $key => $included) {
                foreach ($package[$key] as $index => $label) {
                    $tour->inclusions()->create(['label' => $label, 'is_included' => $included, 'sort_order' => $index + 1]);
                }
            }

            $tour->itineraryItems()->delete();
            foreach ($package['itinerary'] as $index => [$title, $description]) {
                $tour->itineraryItems()->create(compact('title', 'description') + ['sort_order' => $index + 1]);
            }

            $tour->faqs()->updateOrCreate(
                ['question' => 'What does the starting price cover?'],
                [
                    'answer' => 'The starting price is per adult sharing a room. Single-room, third-adult and child rates are confirmed in the written quote.',
                    'sort_order' => 1,
                ],
            );

            $photoSource = Tour::query()->where('slug', 'nyerere-three-day-safari')->firstOrFail();
            foreach ($photoSource->images()->where('path', 'like', '/images/tours/nyerere-three-day-safari/%')->get() as $image) {
                $tour->images()->updateOrCreate(
                    ['path' => $image->path],
                    ['alt_text' => $image->alt_text, 'sort_order' => $image->sort_order],
                );
            }
        });
    }
}
