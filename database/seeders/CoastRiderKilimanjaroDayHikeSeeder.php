<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderKilimanjaroDayHikeSeeder extends Seeder
{
    private const IMAGE = '/images/tours/kilimanjaro-day-hike/gallery/rainforest-stream.webp';

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->firstOrCreate(['slug' => 'kilimanjaro-treks'], [
                'name' => 'Kilimanjaro Treks',
                'description' => 'Guided day hikes and multi-day treks on Mount Kilimanjaro.',
                'image_path' => self::IMAGE,
                'is_active' => true,
            ]);

            $trek = Tour::query()->firstOrNew(['slug' => 'kilimanjaro-day-hike'], [
                'price' => 0,
                'currency' => 'USD',
                'private_available' => true,
                'shared_available' => false,
                'is_published' => true,
            ]);

            $trek->fill([
                'tour_category_id' => $category->id,
                'experience_type' => 'kilimanjaro',
                'title' => 'Kilimanjaro Day Hike',
                'excerpt' => 'Explore the lower rainforest of Mount Kilimanjaro on a guided day hike via Marangu.',
                'description' => 'Start at Marangu Gate and walk through the rainforest with a mountain guide. This day hike stays on the lower slopes, with a turnaround point agreed around your pace, the weather and park conditions. Return to Marangu Gate on the same day.',
                'duration' => '1 Day',
                'location' => 'Marangu Route, Mount Kilimanjaro',
                'cover_image_path' => self::IMAGE,
                'pickup_details' => 'Share your hotel or starting point when requesting a quote. Moshi transfers can be arranged and listed in your proposal.',
                'meta_title' => 'Kilimanjaro Day Hike via Marangu | Coast Rider',
                'meta_description' => 'Request a guided Kilimanjaro day hike through the Marangu rainforest, with a return to the gate on the same day.',
            ])->save();

            foreach ([
                ['Meet at Marangu Gate', 'Meet your guide and complete the park entry arrangements.'],
                ['Guided rainforest hike', 'Walk through the lower forest to a turnaround point suited to your group and the conditions.'],
                ['Return to Marangu Gate', 'Descend with your guide and meet your driver if a return transfer is arranged.'],
            ] as $index => [$title, $description]) {
                $trek->itineraryItems()->updateOrCreate(
                    ['title' => $title],
                    ['description' => $description, 'sort_order' => $index + 1],
                );
            }
        });
    }
}
