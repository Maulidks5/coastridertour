<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderSunsetDinnerSeeder extends Seeder
{
    private const COVER = '/images/tours/private-sunset-dinner-cruise/cover.webp';

    private const GALLERY = [
        ['/images/tours/private-sunset-dinner-cruise/gallery/dhow-sunset.webp', 'Traditional wooden boat resting off a Zanzibar beach at sunset', 1],
        ['/images/tours/private-sunset-dinner-cruise/gallery/ocean-horizon.webp', 'Boats silhouetted across Zanzibar’s golden sunset horizon', 2],
        ['/images/tours/private-sunset-dinner-cruise/gallery/sunset-sailing.webp', 'Traditional dhow sailing across the ocean near Zanzibar at sunset', 3],
        ['/images/tours/private-sunset-dinner-cruise/gallery/seaside-table.webp', 'Elegant private dinner table prepared beside the ocean at sunset', 4],
        ['/images/tours/private-sunset-dinner-cruise/gallery/seafood-dinner.webp', 'Candlelit seafood dinner shared around an intimate table', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = \App\Models\TourCategory::query()->where('slug', 'ocean-islands')->firstOrFail();
            $tour = \App\Models\Tour::query()->firstOrNew(
                ['slug' => 'private-sunset-dinner-cruise'],
                [
                    'tour_category_id' => $category->id,
                    'experience_type' => 'zanzibar_tour',
                    'title' => 'Private Zanzibar Sunset Dinner Cruise',
                    'cover_image_path' => self::COVER,
                    'price' => 0,
                    'currency' => 'USD',
                    'shared_available' => false,
                    'private_available' => true,
                    'large_group_quote' => true,
                    'is_published' => true,
                    'sort_order' => 96,
                ],
            );

            $tour->fill([
                'cover_image_path' => self::COVER,
                'pickup_details' => 'Private return pickup is included from covered South and South-East Coast hotels. Share your hotel name to confirm the pickup time, departure point and any transfer supplement.',
                'title' => 'Private Zanzibar Sunset Dinner Cruise',
                'excerpt' => 'Enjoy a private evening cruise with sunset views, attentive local service and dinner arranged exclusively for your group.',
                'description' => "Mark a special evening with a private cruise along Zanzibar’s coast. Board your vessel with a local crew, settle in for sunset views and enjoy dinner in a relaxed setting reserved for your group.\n\nThe departure point, sailing route, menu and vessel are confirmed before payment. Sunset visibility and the exact route depend on weather and sea conditions, while dietary requirements should be shared when booking.",
                'duration' => 'Half Day (Evening)',
                'location' => 'Zanzibar Coast',
                'meta_title' => 'Private Zanzibar Sunset Dinner Cruise | Coast Rider',
                'meta_description' => 'Book a private Zanzibar sunset dinner cruise with hotel transport, local boat crew and an evening meal arranged for your group.',
            ])->save();

            $this->replaceLabels('tour_highlights', $tour->id, [
                'Private evening cruise reserved for your group',
                'Zanzibar coastal views around sunset',
                'Dinner served during the private experience',
                'Attentive local boat crew and service',
            ]);

            DB::table('tour_inclusions')->where('tour_id', $tour->id)->delete();
            $this->insertInclusions($tour->id, [
                'Private return transport from covered South and South-East Coast hotels',
                'Private cruise and experienced local boat crew',
                'Dinner according to the confirmed menu',
                'Drinking water and confirmed non-alcoholic refreshments',
                'Applicable activity fees, taxes and service charges',
                'Standard boat safety equipment',
            ], [
                'Alcoholic drinks unless listed in writing',
                'Special decorations or premium menu additions unless confirmed',
                'Tips and gratuities',
                'Pickup supplements outside the covered hotel zone',
            ]);

            DB::table('tour_itinerary_items')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_itinerary_items', $tour->id, [
                ['Hotel pickup', 'Meet your driver at the confirmed hotel reception and travel privately to the departure point.'],
                ['Welcome and safety briefing', 'Meet the crew, review the evening plan and receive the required boat-safety guidance.'],
                ['Private sunset cruise', 'Sail along the selected coastal route while enjoying the changing evening light.'],
                ['Dinner service', 'Enjoy the menu confirmed for your group, with dietary requirements arranged in advance.'],
                ['Return to shore', 'Cruise back to the departure point according to the agreed timing and sea conditions.'],
                ['Hotel drop-off', 'Meet your driver for the private evening return transfer.'],
            ], 'title', 'description');

            DB::table('tour_faqs')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_faqs', $tour->id, [
                ['Is dinner included?', 'Yes. Dinner is included according to the menu confirmed before payment. Share allergies, dietary requirements and celebration requests early.'],
                ['Is the boat exclusive to our group?', 'Yes. This is sold as a private cruise. The vessel type and maximum group size are confirmed with your booking.'],
                ['Are alcoholic drinks included?', 'Only drinks listed in your confirmation are included. Alcoholic drinks and premium additions may be arranged separately where available.'],
                ['Is a clear sunset guaranteed?', 'No. The cruise is scheduled around sunset, but colours and visibility depend on the day’s weather and cloud cover.'],
                ['What happens if the sea is unsafe?', 'The operator may adjust, postpone or cancel the cruise for safety. We will explain the available alternative or rescheduling arrangement.'],
            ], 'question', 'answer');

            foreach (self::GALLERY as [$path, $alt, $order]) {
                DB::table('tour_images')->updateOrInsert(
                    ['tour_id' => $tour->id, 'path' => $path],
                    ['alt_text' => $alt, 'sort_order' => $order, 'updated_at' => now(), 'created_at' => now()],
                );
            }
        });
    }

    /** @param array<int, string> $labels */
    private function replaceLabels(string $table, int $tourId, array $labels): void
    {
        DB::table($table)->where('tour_id', $tourId)->delete();
        foreach ($labels as $index => $label) {
            DB::table($table)->insert(['tour_id' => $tourId, 'label' => $label, 'sort_order' => $index + 1, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /**
     * @param  array<int, string>  $included
     * @param  array<int, string>  $excluded
     */
    private function insertInclusions(int $tourId, array $included, array $excluded): void
    {
        foreach ($included as $index => $label) {
            DB::table('tour_inclusions')->insert(['tour_id' => $tourId, 'label' => $label, 'is_included' => true, 'sort_order' => $index + 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach ($excluded as $index => $label) {
            DB::table('tour_inclusions')->insert(['tour_id' => $tourId, 'label' => $label, 'is_included' => false, 'sort_order' => count($included) + $index + 1, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /** @param array<int, array{0: string, 1: string}> $items */
    private function insertPairs(string $table, int $tourId, array $items, string $firstColumn, string $secondColumn): void
    {
        foreach ($items as $index => [$first, $second]) {
            DB::table($table)->insert([
                'tour_id' => $tourId,
                $firstColumn => $first,
                $secondColumn => $second,
                ...($table === 'tour_itinerary_items' ? ['time_label' => null] : []),
                'sort_order' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
