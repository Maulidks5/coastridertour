<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderNyerereHotSpringsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->where('slug', 'tanzania-safaris')->firstOrFail();
            $tour = Tour::query()->firstOrNew(['slug' => 'nyerere-three-day-hot-springs']);
            $package = [
                'title' => '3-Day Nyerere Hot Springs Safari',
                'excerpt' => 'Pair classic Nyerere game drives with a full-day journey towards the remote Beho Beho hot springs.',
                'description' => "Fly from Zanzibar for a first-day game drive and hot picnic lunch, then dedicate day two to a guided game-drive journey towards the Beho Beho hot-springs area. Stay two nights on full board before returning to Zanzibar.\n\nAccess and the exact route depend on park, road and weather conditions.",
                'pickup' => 'Zanzibar hotel transfers and return flights are included. Passport details are required before confirmation.',
                'meta_title' => '3-Day Nyerere Hot Springs Safari | Coast Rider', 'meta_description' => 'Combine Nyerere game drives, Beho Beho hot springs, flights and two full-board safari-lodge nights.',
                'highlights' => ['Return flights from Zanzibar', 'Nyerere game drives', 'Beho Beho hot-springs journey', 'Hot picnic bush lunch', 'Two full-board safari-lodge nights'],
                'included' => [...['Return domestic flights from Zanzibar', 'Zanzibar hotel pickup, airport transfers and return', 'Safari activities listed in the itinerary', 'Park entrance and aircraft landing fees', 'Meals listed in the itinerary', 'Professional English-speaking driver-guide'], 'Two nights full-board accommodation', 'Hot-springs itinerary when accessible'], 'excluded' => ['Travel insurance', 'Tips and gratuities', 'Personal expenses and premium drinks', 'Room or lodge upgrades not stated in the package'],
                'itinerary' => [['Day 1 · Flight and game drive', 'Fly to Nyerere and begin the safari with a hot picnic lunch.'], ['Day 2 · Beho Beho hot springs', 'Explore the remote area by guided safari vehicle when access permits.'], ['Day 3 · Breakfast and return', 'Fly back to Zanzibar and transfer to your hotel.']],
            ];

            $tour->fill([
                'tour_category_id' => $category->id,
                'experience_type' => 'safari',
                'title' => $package['title'],
                'excerpt' => $package['excerpt'],
                'description' => $package['description'],
                'duration' => '3 Days / 2 Nights',
                'location' => 'Nyerere National Park',
                'price' => 591,
                'currency' => 'USD',
                'shared_available' => false,
                'private_available' => true,
                'cover_image_path' => '/images/tours/nyerere-three-day-safari/cover.webp',
                'pickup_details' => $package['pickup'],
                'meta_title' => $package['meta_title'],
                'meta_description' => $package['meta_description'],
                'is_published' => true,
                'sort_order' => 6,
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
