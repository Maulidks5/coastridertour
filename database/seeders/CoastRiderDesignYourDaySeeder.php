<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderDesignYourDaySeeder extends Seeder
{
    private const COVER = '/images/tours/design-your-day-private-tour/cover.webp';

    private const GALLERY = [
        ['/images/tours/design-your-day-private-tour/gallery/stone-town.webp', 'Aerial view of historic Stone Town for a custom cultural itinerary', 1],
        ['/images/tours/design-your-day-private-tour/gallery/spice-farm.webp', 'Tropical fruits representing a Zanzibar spice farm experience', 2],
        ['/images/tours/design-your-day-private-tour/gallery/jozani-forest.webp', 'Zanzibar red colobus monkey for a Jozani Forest itinerary', 3],
        ['/images/tours/design-your-day-private-tour/gallery/ocean-adventure.webp', 'Traditional boat and clear water for a private ocean experience', 4],
        ['/images/tours/design-your-day-private-tour/gallery/sunset-dhow.webp', 'Traditional dhow at sunset for a personalised evening experience', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = \App\Models\TourCategory::query()->where('slug', 'culture-heritage')->firstOrFail();
            $tour = \App\Models\Tour::query()->firstOrNew(
                ['slug' => 'design-your-day-private-tour'],
                [
                    'tour_category_id' => $category->id,
                    'experience_type' => 'zanzibar_tour',
                    'title' => 'Design Your Day Private Zanzibar Tour',
                    'cover_image_path' => self::COVER,
                    'price' => 0,
                    'currency' => 'USD',
                    'shared_available' => false,
                    'private_available' => true,
                    'large_group_quote' => true,
                    'is_published' => true,
                    'sort_order' => 97,
                ],
            );

            $tour->fill([
                'cover_image_path' => self::COVER,
                'pickup_details' => 'Share your hotel name when requesting a quote so we can confirm pickup and any transfer supplement.',
                'title' => 'Design Your Day Private Zanzibar Tour',
                'excerpt' => 'Build a flexible full-day private Zanzibar itinerary around your group’s interests, for up to six guests.',
                'description' => "Create a private day that reflects what your group wants to experience. Choose from suitable cultural, nature, village, coastal or scenic stops, then let our team organise a practical route around your hotel, available time and local conditions.\n\nRequest a quote for your group of up to six guests. Before payment, we confirm the final route, transport, guide and the entrance fees included in your tailored itinerary. Premium boat trips, meals or special activities may require an adjusted quotation.",
                'duration' => 'Full Day',
                'location' => 'Zanzibar',
                'meta_title' => 'Design Your Day Private Zanzibar Tour | Coast Rider',
                'meta_description' => 'Design a flexible full-day private Zanzibar tour for up to six guests with transport, local guide and agreed entrance fees included.',
            ])->save();

            $this->replaceLabels('tour_highlights', $tour->id, [
                'Flexible private itinerary for up to six guests',
                'Choose experiences that match your interests',
                'Practical route planned around your hotel',
                'Group quote with inclusions confirmed',
            ]);

            DB::table('tour_inclusions')->where('tour_id', $tour->id)->delete();
            $this->insertInclusions($tour->id, [
                'Private return transport from covered South and South-East Coast hotels',
                'Professional local tour guide',
                'Entrance fees specifically listed in the confirmed itinerary',
                'Route planning and booking coordination',
                'Government taxes and service charges',
            ], [
                'Lunch, food and drinks unless confirmed in writing',
                'Premium boat trips and special activities unless listed',
                'Tips and gratuities',
                'Personal purchases',
                'Pickup supplements outside the covered hotel zone',
            ]);

            DB::table('tour_itinerary_items')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_itinerary_items', $tour->id, [
                ['Share your interests', 'Tell us your date, hotel, group size and the types of places or activities you would most like to experience.'],
                ['Receive a practical plan', 'We propose a route that fits a full day while considering distance, opening hours and local conditions.'],
                ['Confirm inclusions', 'Review the exact stops, entrance fees, pickup time and any optional supplements before payment.'],
                ['Private hotel pickup', 'Meet your driver and guide at the confirmed hotel reception on the tour date.'],
                ['Enjoy your tailored day', 'Follow the agreed itinerary at a comfortable pace, with practical adjustments made when necessary.'],
                ['Hotel drop-off', 'Return privately to your hotel after the final confirmed stop.'],
            ], 'title', 'description');

            DB::table('tour_faqs')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_faqs', $tour->id, [
                ['Can we choose any Zanzibar activity?', 'You can share your preferences, but the final plan must fit the available time, distance, opening hours and budget. Premium boat trips or special activities may cost extra.'],
                ['Is lunch included?', 'Lunch is not included unless it is specifically added and written into your confirmation.'],
                ['Can more than six guests join?', 'Yes, but groups above six require a custom quotation so we can arrange the right vehicle, guide and activity capacity.'],
                ['When is the itinerary final?', 'The itinerary and full list of inclusions are confirmed before payment, after we receive your date, hotel, group details and interests.'],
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
