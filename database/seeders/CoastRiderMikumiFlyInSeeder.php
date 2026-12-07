<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderMikumiFlyInSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->where('slug', 'tanzania-safaris')->firstOrFail();
            $tour = Tour::query()->firstOrNew(['slug' => 'mikumi-day-safari']);
            $package = [
                'title' => '1-Day Mikumi Fly-In Safari',
                'excerpt' => 'Fly from Zanzibar for a full day of shared game drives, wildlife viewing and bush lunch in Mikumi National Park.',
                'description' => "Begin with early hotel pickup and a domestic flight from Zanzibar to Mikumi. Join a professional guide for morning and afternoon shared game drives across open savannah known for elephants, lions, giraffes, zebras, buffalo and hippos.\n\nBush lunch, park fees, drinking water and same-day return flight are included. Wildlife sightings and flight times depend on natural conditions and the operating airline.",
                'pickup' => 'Early-morning hotel pickup in Zanzibar, airport transfer and evening return are included. Passport details are required for the domestic flights.',
                'meta_title' => '1-Day Mikumi Safari from Zanzibar | Coast Rider', 'meta_description' => 'Fly from Zanzibar to Mikumi for shared 4x4 game drives, park fees, bush lunch, guide, water and same-day return.',
                'highlights' => ['Return domestic flights from Zanzibar', 'Full-day Mikumi National Park safari', 'Shared guided game drives in a 4x4', 'Elephants, lions, giraffes, zebras and hippos', 'Bush lunch inside the national park', 'Same-day return to Zanzibar'],
                'included' => ['Return Zanzibar–Mikumi domestic flights', 'Zanzibar hotel and airport transfers', 'Shared 4x4 game drives', 'Professional English-speaking safari guide', 'Bush lunch and drinking water', 'Park entrance and landing fees'],
                'excluded' => ['Travel insurance', 'Alcoholic and soft drinks', 'Personal expenses, tips and gratuities'],
                'itinerary' => [['Hotel pickup and flight', 'Transfer to Zanzibar Airport for the early flight to Mikumi.'], ['Morning game drive', 'Meet the guide and begin wildlife viewing in a shared 4x4.'], ['Bush lunch', 'Enjoy the included lunch inside the national park.'], ['Afternoon game drive', 'Continue across suitable wildlife areas before the flight.'], ['Return to Zanzibar', 'Fly back and transfer to your confirmed hotel.']],
            ];

            $tour->fill([
                'tour_category_id' => $category->id,
                'experience_type' => 'safari',
                'title' => $package['title'],
                'excerpt' => $package['excerpt'],
                'description' => $package['description'],
                'duration' => '1 Day',
                'location' => 'Mikumi National Park',
                'price' => 400,
                'currency' => 'USD',
                'shared_available' => false,
                'private_available' => true,
                'cover_image_path' => '/images/tours/mikumi-day-safari/cover.webp',
                'pickup_details' => $package['pickup'],
                'meta_title' => $package['meta_title'],
                'meta_description' => $package['meta_description'],
                'is_published' => true,
                'sort_order' => 2,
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

            $groundSafari = Tour::query()->where('slug', 'mikumi-day-safari-from-zanzibar')->firstOrFail();
            foreach ($groundSafari->images()->where('path', 'like', '/images/tours/mikumi-day-safari/%')->get() as $image) {
                $tour->images()->updateOrCreate(
                    ['path' => $image->path],
                    ['alt_text' => $image->alt_text, 'sort_order' => $image->sort_order],
                );
            }
        });
    }
}
