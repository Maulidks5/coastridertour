<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderNyerereTwoDrivesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->where('slug', 'tanzania-safaris')->firstOrFail();
            $tour = Tour::query()->firstOrNew(['slug' => 'nyerere-two-day-two-drives']);
            $package = [
                'title' => '2-Day Nyerere Safari · Two Game Drives',
                'excerpt' => 'Spend two days exploring Nyerere with two guided game drives, full-board accommodation and flights from Zanzibar.',
                'description' => "Fly from Zanzibar for two guided game-drive sessions in Nyerere National Park. Enjoy hot picnic lunches, an overnight full-board stay and more time searching for wildlife before returning to Zanzibar on day two.\n\nThe programme follows flight schedules, park conditions and the final lodge confirmation.",
                'pickup' => 'Zanzibar hotel pickup, airport transfers and return flights are included. Passport details are required for ticketing.',
                'meta_title' => '2-Day Nyerere Safari with Two Game Drives | Coast Rider', 'meta_description' => 'Fly from Zanzibar for two Nyerere game drives, hot picnic lunches and one full-board safari-lodge night.',
                'highlights' => ['Return flights from Zanzibar', 'Two guided Nyerere game drives', 'Hot picnic lunches in the bush', 'One full-board safari-lodge night', 'More time for wildlife viewing'],
                'included' => [...['Return domestic flights from Zanzibar', 'Zanzibar hotel pickup, airport transfers and return', 'Safari activities listed in the itinerary', 'Park entrance and aircraft landing fees', 'Meals listed in the itinerary', 'Professional English-speaking driver-guide'], 'One night full-board accommodation', 'Two game drives as listed'], 'excluded' => ['Travel insurance', 'Tips and gratuities', 'Personal expenses and premium drinks', 'Room or lodge upgrades not stated in the package'],
                'itinerary' => [['Day 1 · Flight and first game drive', 'Fly from Zanzibar, begin the safari and stay overnight on full board.'], ['Day 2 · Second game drive and return', 'Enjoy another guided drive and picnic lunch before flying back to Zanzibar.']],
            ];

            $tour->fill([
                'tour_category_id' => $category->id,
                'experience_type' => 'safari',
                'title' => $package['title'],
                'excerpt' => $package['excerpt'],
                'description' => $package['description'],
                'duration' => '2 Days / 1 Night',
                'location' => 'Nyerere National Park',
                'price' => 522,
                'currency' => 'USD',
                'shared_available' => false,
                'private_available' => true,
                'cover_image_path' => '/images/tours/nyerere-three-day-safari/cover.webp',
                'pickup_details' => $package['pickup'],
                'meta_title' => $package['meta_title'],
                'meta_description' => $package['meta_description'],
                'is_published' => true,
                'sort_order' => 5,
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
