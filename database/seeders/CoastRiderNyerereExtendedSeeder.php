<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderNyerereExtendedSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->where('slug', 'tanzania-safaris')->firstOrFail();
            $tour = Tour::query()->firstOrNew(['slug' => 'nyerere-four-day-extended']);
            $package = [
                'title' => '4-Day Extended Nyerere Safari',
                'excerpt' => 'Explore Nyerere through a bushwalk, Rufiji boat safari, full-day game drive and Beho Beho hot-springs journey.',
                'description' => "Spend four days combining Nyerere’s signature activities: a guided bushwalk, Rufiji River boat safari, full-day game drive and a journey towards the Beho Beho hot springs. Three full-board nights provide a more relaxed pace.\n\nFlights, Zanzibar transfers, park fees, listed meals and professional guiding are included.",
                'pickup' => 'Return Zanzibar hotel and airport transfers are included. Passport details are required for domestic flights.',
                'meta_title' => '4-Day Extended Nyerere Safari | Coast Rider', 'meta_description' => 'Explore Nyerere for four days with game drives, bushwalk, Rufiji boat safari, hot springs, flights and full board.',
                'highlights' => ['Return flights from Zanzibar', 'Guided bushwalk', 'Rufiji River boat safari', 'Full-day Nyerere game drive', 'Beho Beho hot springs', 'Three full-board nights'],
                'included' => [...['Return domestic flights from Zanzibar', 'Zanzibar hotel pickup, airport transfers and return', 'Safari activities listed in the itinerary', 'Park entrance and aircraft landing fees', 'Meals listed in the itinerary', 'Professional English-speaking driver-guide'], 'Three nights full-board accommodation', 'Boat safari, bushwalk and hot-springs itinerary'], 'excluded' => ['Travel insurance', 'Tips and gratuities', 'Personal expenses and premium drinks', 'Room or lodge upgrades not stated in the package'],
                'itinerary' => [['Day 1 · Bushwalk and boat safari', 'Fly in and explore by foot and boat.'], ['Day 2 · Full-day game drive', 'Spend the day searching for wildlife.'], ['Day 3 · Beho Beho hot springs', 'Travel through the remote park area when accessible.'], ['Day 4 · Breakfast and return', 'Fly to Zanzibar and transfer to your hotel.']],
            ];

            $tour->fill([
                'tour_category_id' => $category->id,
                'experience_type' => 'safari',
                'title' => $package['title'],
                'excerpt' => $package['excerpt'],
                'description' => $package['description'],
                'duration' => '4 Days / 3 Nights',
                'location' => 'Nyerere National Park',
                'price' => 712,
                'currency' => 'USD',
                'shared_available' => false,
                'private_available' => true,
                'cover_image_path' => '/images/tours/nyerere-three-day-safari/cover.webp',
                'pickup_details' => $package['pickup'],
                'meta_title' => $package['meta_title'],
                'meta_description' => $package['meta_description'],
                'is_published' => true,
                'sort_order' => 7,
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
