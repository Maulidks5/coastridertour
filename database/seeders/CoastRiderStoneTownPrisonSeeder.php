<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderStoneTownPrisonSeeder extends Seeder
{
    private const COVER = '/images/tours/stone-town-prison-island/cover.webp';

    private const GALLERY = [
        ['/images/tours/stone-town-prison-island/gallery/historic-alley.webp', 'Sunlit historic alley during a guided Stone Town walk', 1],
        ['/images/tours/stone-town-prison-island/gallery/zanzibari-door.webp', 'Traditional carved Zanzibari doorway in Stone Town', 2],
        ['/images/tours/stone-town-prison-island/gallery/boat-crossing.webp', 'Traditional sailing boat crossing Zanzibar’s turquoise coastal water', 3],
        ['/images/tours/stone-town-prison-island/gallery/giant-tortoise.webp', 'Close view of an Aldabra giant tortoise on Prison Island', 4],
        ['/images/tours/stone-town-prison-island/gallery/tortoise-sanctuary.webp', 'Aldabra giant tortoise in the island sanctuary', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = \App\Models\TourCategory::query()->where('slug', 'culture-heritage')->firstOrFail();
            $tour = \App\Models\Tour::query()->firstOrNew(
                ['slug' => 'stone-town-prison-island'],
                [
                    'tour_category_id' => $category->id,
                    'experience_type' => 'zanzibar_tour',
                    'title' => 'Stone Town & Prison Island Tour',
                    'cover_image_path' => self::COVER,
                    'price' => 0,
                    'currency' => 'USD',
                    'shared_available' => false,
                    'private_available' => true,
                    'large_group_quote' => true,
                    'is_published' => true,
                    'sort_order' => 95,
                ],
            );

            $tour->fill([
                'cover_image_path' => self::COVER,
                'pickup_details' => 'Private return transport is included from covered South and South-East Coast hotels. Share your hotel name to confirm pickup and any supplement.',
                'title' => 'Stone Town & Prison Island Tour',
                'excerpt' => 'Combine Stone Town’s cultural heritage with a private boat visit to Prison Island and its giant tortoises in one full-day experience.',
                'description' => "Discover two of Zanzibar’s best-known historic experiences in one privately arranged day. Walk through Stone Town with a local guide, exploring its narrow streets, distinctive architecture, market atmosphere and multicultural history.\n\nContinue by boat to Prison Island for a guided visit, where you can learn about the island’s past and see its giant tortoises. The order of activities may change according to weather, sea conditions, opening hours and the most practical pickup route.",
                'duration' => 'Full Day',
                'location' => 'Stone Town & Prison Island',
                'meta_title' => 'Stone Town & Prison Island Private Tour | Coast Rider',
                'meta_description' => 'Book a full-day private Stone Town and Prison Island tour with transport, local guide, boat transfer and applicable entrance fees.',
            ])->save();

            $this->replaceLabels('tour_highlights', $tour->id, [
                'Privately guided Stone Town heritage walk',
                'See historic architecture and carved Zanzibar doors',
                'Private boat journey to Prison Island',
                'Visit the island’s giant tortoise sanctuary',
            ]);

            DB::table('tour_inclusions')->where('tour_id', $tour->id)->delete();
            $this->insertInclusions($tour->id, [
                'Private return transport from covered South and South-East Coast hotels',
                'Professional local tour guide',
                'Return boat transport to Prison Island',
                'Applicable entrance fees on the confirmed itinerary',
                'Government taxes and service charges',
            ], [
                'Lunch, food and drinks unless confirmed in writing',
                'Tips and gratuities',
                'Personal purchases',
                'Pickup supplements outside the covered hotel zone',
            ]);

            DB::table('tour_itinerary_items')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_itinerary_items', $tour->id, [
                ['Hotel pickup', 'Meet your driver at the confirmed hotel reception and travel privately to Stone Town.'],
                ['Stone Town heritage walk', 'Explore selected historic streets, architecture, market scenes and cultural landmarks with your local guide.'],
                ['Boat departure', 'Meet the boat crew on the Stone Town coast and cross to Prison Island when sea conditions permit.'],
                ['Prison Island visit', 'Learn about the island’s history and visit the giant tortoise area with your guide.'],
                ['Return to Stone Town', 'Travel back by boat and enjoy agreed free time or a refreshment stop at your own expense.'],
                ['Hotel drop-off', 'Meet your driver for the private return transfer to your hotel.'],
            ], 'title', 'description');

            DB::table('tour_faqs')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_faqs', $tour->id, [
                ['How long is the combined tour?', 'It is a full-day experience. Exact pickup and return times depend on your hotel, traffic, walking pace and sea conditions.'],
                ['Are the boat and entrance fees included?', 'Yes. Return boat transport and applicable entrance fees on the confirmed itinerary are included in the package.'],
                ['Is lunch included?', 'No. Lunch is not included in the standard rate unless it is specifically added and confirmed before payment.'],
                ['Can the activity order change?', 'Yes. The guide may begin with Prison Island or Stone Town depending on weather, sea conditions, opening hours and logistics.'],
                ['What should I bring?', 'Bring comfortable walking shoes, respectful light clothing, sun protection and a waterproof bag for personal items.'],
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
