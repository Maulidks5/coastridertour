<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderStoneTownSpiceSeeder extends Seeder
{
    private const COVER = '/images/tours/stone-town-spice-tour/cover.webp';

    private const GALLERY = [
        ['/images/tours/stone-town-spice-tour/gallery/breadfruit.webp', 'Breadfruit growing beneath tropical leaves at a Zanzibar spice farm', 1],
        ['/images/tours/stone-town-spice-tour/gallery/cloves.webp', 'Aromatic dried cloves introduced during the spice farm visit', 2],
        ['/images/tours/stone-town-spice-tour/gallery/stone-town-waterfront.webp', 'Historic Stone Town waterfront beside the Indian Ocean', 3],
        ['/images/tours/stone-town-spice-tour/gallery/historic-alley.webp', 'Sunlit narrow alley during a guided Stone Town walk', 4],
        ['/images/tours/stone-town-spice-tour/gallery/street-life.webp', 'Everyday street life among Stone Town’s historic buildings', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = \App\Models\TourCategory::query()->where('slug', 'culture-heritage')->firstOrFail();
            $tour = \App\Models\Tour::query()->firstOrNew(
                ['slug' => 'stone-town-spice-tour'],
                [
                    'tour_category_id' => $category->id,
                    'experience_type' => 'zanzibar_tour',
                    'title' => 'Stone Town & Spice Farm Tour',
                    'cover_image_path' => self::COVER,
                    'price' => 0,
                    'currency' => 'USD',
                    'shared_available' => false,
                    'private_available' => true,
                    'large_group_quote' => true,
                    'is_published' => true,
                    'sort_order' => 94,
                ],
            );

            $tour->fill([
                'cover_image_path' => self::COVER,
                'pickup_details' => 'Private return transport is included from covered South and South-East Coast hotels. Share your hotel name to confirm pickup and any supplement.',
                'title' => 'Stone Town & Spice Farm Tour',
                'excerpt' => 'Experience Stone Town’s cultural heritage and the aromas of a Zanzibar spice farm during one privately guided full-day tour.',
                'description' => "Combine Zanzibar’s historic capital with the island’s spice-growing heritage in one practical private itinerary. Explore Stone Town’s narrow streets, carved doors, market atmosphere and selected landmarks with a knowledgeable local guide.\n\nAt a spice farm, discover how familiar spices, seasonal fruits and useful tropical plants grow. The route and order may change with opening hours, traffic, seasonal availability and your confirmed pickup location.",
                'duration' => 'Full Day',
                'location' => 'Stone Town & Zanzibar Spice Farms',
                'meta_title' => 'Stone Town & Spice Farm Private Tour | Coast Rider',
                'meta_description' => 'Book a full-day private Stone Town and Zanzibar Spice Farm tour with hotel transport, professional guide and entrance fees included.',
            ])->save();

            $this->replaceLabels('tour_highlights', $tour->id, [
                'Privately guided Stone Town heritage walk',
                'Discover Zanzibar’s architecture and cultural history',
                'Interactive guided walk through a spice farm',
                'See and smell seasonal spices and tropical plants',
            ]);

            DB::table('tour_inclusions')->where('tour_id', $tour->id)->delete();
            $this->insertInclusions($tour->id, [
                'Private return transport from covered South and South-East Coast hotels',
                'Professional local tour guide',
                'Applicable Stone Town and spice-farm entrance fees',
                'Seasonal spice or fruit tasting when available',
                'Government taxes and service charges',
            ], [
                'Lunch, food and additional drinks unless confirmed in writing',
                'Spices, soaps and other personal purchases',
                'Tips and gratuities',
                'Pickup supplements outside the covered hotel zone',
            ]);

            DB::table('tour_itinerary_items')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_itinerary_items', $tour->id, [
                ['Hotel pickup', 'Meet your driver at the confirmed hotel reception and begin the private journey.'],
                ['Stone Town heritage walk', 'Explore selected streets, architecture, market scenes and cultural landmarks with your local guide.'],
                ['Transfer to the spice farm', 'Travel privately from Stone Town to the selected farm, with the activity order adjusted when practical.'],
                ['Guided spice walk', 'See and smell seasonal spices, fruits and tropical plants while learning about their growth and traditional uses.'],
                ['Tasting and free time', 'Taste available seasonal produce and browse local products without any obligation to buy.'],
                ['Hotel drop-off', 'Meet your driver for the return journey to your confirmed hotel.'],
            ], 'title', 'description');

            DB::table('tour_faqs')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_faqs', $tour->id, [
                ['How long is this combination tour?', 'It is a full-day private experience. Total time depends on hotel location, traffic, walking pace and the confirmed route.'],
                ['Are entrance fees included?', 'Yes. Applicable entrance fees on the confirmed Stone Town and spice-farm itinerary are included in the package.'],
                ['Is lunch included?', 'No. Lunch is not included in the standard rate unless it is specifically added and confirmed before payment.'],
                ['Do we have to buy spices?', 'No. Buying spices or other farm products is optional and is not part of the tour price.'],
                ['Can the tour order change?', 'Yes. Stone Town or the spice farm may come first depending on traffic, opening hours, seasonal conditions and pickup logistics.'],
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
