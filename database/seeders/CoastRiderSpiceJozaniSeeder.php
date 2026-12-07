<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderSpiceJozaniSeeder extends Seeder
{
    private const COVER = '/images/tours/spice-jozani-forest/cover.webp';

    private const GALLERY = [
        ['/images/tours/spice-jozani-forest/gallery/breadfruit.webp', 'Breadfruit growing beneath tropical leaves at a Zanzibar spice farm', 1],
        ['/images/tours/spice-jozani-forest/gallery/cloves.webp', 'Aromatic dried cloves introduced during the spice farm visit', 2],
        ['/images/tours/spice-jozani-forest/gallery/tropical-fruit.webp', 'Fresh pineapples and mangoes ready for a tropical fruit tasting', 3],
        ['/images/tours/spice-jozani-forest/gallery/red-colobus-forest.webp', 'Zanzibar red colobus monkey among the trees in Jozani Forest', 4],
        ['/images/tours/spice-jozani-forest/gallery/red-colobus-branch.webp', 'Red colobus monkey resting on a forest branch', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = \App\Models\TourCategory::query()->where('slug', 'nature-wildlife')->firstOrFail();
            $tour = \App\Models\Tour::query()->firstOrNew(
                ['slug' => 'spice-jozani-forest'],
                [
                    'tour_category_id' => $category->id,
                    'experience_type' => 'zanzibar_tour',
                    'title' => 'Spice Farm & Jozani Forest Tour',
                    'cover_image_path' => self::COVER,
                    'price' => 0,
                    'currency' => 'USD',
                    'shared_available' => false,
                    'private_available' => true,
                    'large_group_quote' => true,
                    'is_published' => true,
                    'sort_order' => 93,
                ],
            );

            $tour->fill([
                'cover_image_path' => self::COVER,
                'pickup_details' => 'Private return transport is included from covered South and South-East Coast hotels. Share your hotel name to confirm pickup and any supplement.',
                'title' => 'Spice Farm & Jozani Forest Tour',
                'excerpt' => 'Combine Zanzibar’s spice-growing heritage with a guided walk through Jozani Forest and its red colobus habitat.',
                'description' => "Experience two sides of Zanzibar’s natural heritage in one privately arranged day. Walk through a spice farm with a local guide to discover seasonal spices, tropical fruits and useful plants, then explore the protected habitats of Jozani Chwaka Bay National Park.\n\nAt Jozani, learn about forest conservation and look for free-ranging red colobus monkeys from a respectful distance. The activity order and exact forest route may change with traffic, seasonal conditions, park access and wildlife movement.",
                'duration' => 'Full Day',
                'location' => 'Zanzibar Spice Farms & Jozani Forest',
                'meta_title' => 'Spice Farm & Jozani Forest Private Tour | Coast Rider',
                'meta_description' => 'Book a full-day private Spice Farm and Jozani Forest tour with hotel transport, professional guide and applicable entrance fees.',
            ])->save();

            $this->replaceLabels('tour_highlights', $tour->id, [
                'Guided walk through a Zanzibar spice farm',
                'Discover seasonal spices and tropical plants',
                'Explore Jozani’s protected forest habitat',
                'Look for endemic Zanzibar red colobus monkeys',
            ]);

            DB::table('tour_inclusions')->where('tour_id', $tour->id)->delete();
            $this->insertInclusions($tour->id, [
                'Private return transport from covered South and South-East Coast hotels',
                'Professional local tour guide',
                'Spice-farm and Jozani National Park entrance fees',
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
                ['Guided spice walk', 'See and smell seasonal spices, fruits and useful tropical plants while learning how they grow.'],
                ['Transfer to Jozani', 'Travel privately to Jozani Chwaka Bay National Park, with the activity order adjusted when practical.'],
                ['Forest nature walk', 'Explore suitable forest trails while learning about native plants, habitats and conservation.'],
                ['Red colobus viewing', 'Observe free-ranging red colobus monkeys from a respectful distance when they are present.'],
                ['Mangrove habitat and return', 'Visit the mangrove boardwalk when conditions allow, then meet your driver for the hotel transfer.'],
            ], 'title', 'description');

            DB::table('tour_faqs')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_faqs', $tour->id, [
                ['How long is this combination tour?', 'It is a full-day private experience. Total time depends on your hotel, traffic, walking pace and local conditions.'],
                ['Are all entrance fees included?', 'Yes. The applicable spice-farm and Jozani National Park entrance fees are included in the listed rate.'],
                ['Are monkey sightings guaranteed?', 'No. Red colobus monkeys are free-ranging wildlife. They are commonly seen, but sightings cannot be guaranteed.'],
                ['Is lunch included?', 'No. Lunch is not included in the standard rate unless it is specifically added and confirmed before payment.'],
                ['What should I bring?', 'Wear comfortable walking shoes and bring sun protection, insect repellent and drinking water.'],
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
