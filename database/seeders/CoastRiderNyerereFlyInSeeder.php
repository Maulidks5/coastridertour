<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderNyerereFlyInSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->where('slug', 'tanzania-safaris')->firstOrFail();
            $tour = Tour::query()->firstOrNew(['slug' => 'nyerere-day-safari']);
            $package = [
                'title' => '1-Day Nyerere Fly-In Safari',
                'excerpt' => 'Fly from Zanzibar for open-vehicle game drives, a hot bush lunch and same-day return from Nyerere National Park.',
                'description' => "Fly from Zanzibar to Nyerere National Park for a full day in one of Africa’s largest protected wilderness areas. Explore by open 4WD with an English-speaking driver-guide, pausing for coffee or tea and a hot picnic lunch in the bush.\n\nFlights, Zanzibar transfers, park and landing fees, lunch and the game drive are included. Wildlife sightings cannot be guaranteed.",
                'pickup' => 'Early hotel pickup, Zanzibar Airport transfers and same-day return are included. Full passport details are required before ticketing.',
                'meta_title' => '1-Day Nyerere Safari from Zanzibar | Coast Rider', 'meta_description' => 'Fly from Zanzibar to Nyerere for an open-vehicle game drive, park fees, hot bush lunch, guide and same-day return.',
                'highlights' => ['Return domestic flights from Zanzibar', 'Open-vehicle Nyerere game drive', 'Coffee or tea break in the bush', 'Hot picnic lunch with table and chairs', 'Same-day return to Zanzibar'],
                'included' => ['Return domestic flights from Zanzibar', 'Zanzibar hotel pickup, airport transfers and return', 'Safari activities listed in the itinerary', 'Park entrance and aircraft landing fees', 'Meals listed in the itinerary', 'Professional English-speaking driver-guide'],
                'excluded' => ['Accommodation', ...['Travel insurance', 'Tips and gratuities', 'Personal expenses and premium drinks', 'Room or lodge upgrades not stated in the package']],
                'itinerary' => [['Hotel pickup and flight', 'Transfer to Zanzibar Airport and fly to Nyerere.'], ['Open-vehicle game drive', 'Explore suitable park areas with a professional driver-guide.'], ['Bush break and lunch', 'Enjoy coffee or tea and a hot picnic lunch.'], ['Return to Zanzibar', 'Fly back and transfer to your hotel.']],
            ];

            $tour->fill([
                'tour_category_id' => $category->id,
                'experience_type' => 'safari',
                'title' => $package['title'],
                'excerpt' => $package['excerpt'],
                'description' => $package['description'],
                'duration' => '1 Day',
                'location' => 'Nyerere National Park',
                'price' => 366,
                'currency' => 'USD',
                'shared_available' => false,
                'private_available' => true,
                'cover_image_path' => '/images/tours/nyerere-three-day-safari/cover.webp',
                'pickup_details' => $package['pickup'],
                'meta_title' => $package['meta_title'],
                'meta_description' => $package['meta_description'],
                'is_published' => true,
                'sort_order' => 3,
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
