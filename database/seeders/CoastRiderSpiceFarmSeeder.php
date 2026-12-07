<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderSpiceFarmSeeder extends Seeder
{
    private const COVER = '/images/tours/spice-tour/cover.webp';

    private const GALLERY = [
        ['/images/tours/spice-tour/gallery/breadfruit.webp', 'Breadfruit growing beneath green tropical leaves in Zanzibar', 1],
        ['/images/tours/spice-tour/gallery/cloves.webp', 'Close-up view of aromatic dried cloves', 2],
        ['/images/tours/spice-tour/gallery/spices.webp', 'Cinnamon, cloves, nutmeg and other whole spices', 3],
        ['/images/tours/spice-tour/gallery/fruit-stall.webp', 'Fresh pineapples and mangoes at a Zanzibar fruit stall', 4],
        ['/images/tours/spice-tour/gallery/jackfruit.webp', 'Jackfruit growing naturally on a tropical tree', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $tour = DB::table('tours')->where('slug', 'spice-tour')->lockForUpdate()->first();

            if (! $tour) {
                throw new \RuntimeException('The Spice Farm tour must exist before its content is imported.');
            }

            DB::table('tours')->where('id', $tour->id)->update([
                'title' => 'Zanzibar Spice Farm Tour',
                'cover_image_path' => self::COVER,
                'excerpt' => 'Explore a working spice farm privately with covered-area hotel transfer, local guides and seasonal spice and tropical-fruit tasting.',
                'description' => "Discover why Zanzibar is known as the Spice Island during a private guided walk through a working farm. See how cloves, vanilla, cinnamon, cardamom, black pepper, nutmeg, tropical fruits and useful local plants grow while the farm host explains their scents, flavours and traditional uses.\n\nThe tour is interactive and changes naturally with the season, so the plants and fruits available for tasting vary throughout the year. The standard half-day package includes seasonal tasting but not lunch. A Swahili lunch or cooking experience can be added before confirmation.",
                'duration' => 'Half Day',
                'location' => 'Zanzibar Spice Farms',
                'pickup_details' => 'Private return pickup is included from covered South and South-East Coast hotels. Share your exact hotel when requesting the tour. Stone Town, North, North-East and other areas may receive a lower or adjusted transfer rate.',
                'meta_title' => 'Private Zanzibar Spice Farm Tour | Coast Rider',
                'meta_description' => 'Visit a Zanzibar spice farm privately with hotel transfer, local guides, entrance fees and seasonal spice, fruit and coconut tasting.',
                'updated_at' => now(),
            ]);

            $this->replaceLabels('tour_highlights', $tour->id, [
                'Private guided walk through a working Zanzibar spice farm',
                'See and smell cloves, vanilla, cinnamon and seasonal spices',
                'Discover tropical fruits and useful local plants',
                'Seasonal spice, fruit and coconut tasting when available',
                'Learn about Zanzibar’s spice-trade heritage and local uses',
            ]);

            DB::table('tour_inclusions')->where('tour_id', $tour->id)->delete();
            $this->insertInclusions($tour->id, [
                'Private return hotel transfer from covered South and South-East Coast areas',
                'Professional local guide and spice-farm host',
                'Private guided walk through a working spice farm',
                'Applicable spice-farm entrance and activity fees',
                'Seasonal spice, fruit and coconut tasting when available',
                'Drinking water, government taxes and service charges',
            ], [
                'Swahili lunch, cooking experience and additional drinks',
                'Spices, soaps, oils and other personal purchases',
                'Transfer supplements outside the covered pickup zone',
                'Travel insurance, tips and gratuities',
            ]);

            DB::table('tour_itinerary_items')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_itinerary_items', $tour->id, [
                ['Private hotel pickup', 'Meet your driver at the confirmed hotel reception and travel privately to the selected spice farm.'],
                ['Farm welcome', 'Meet the local host and receive an introduction to the farm and Zanzibar’s spice history.'],
                ['Guided spice walk', 'See, smell and learn about seasonal spices, fruits and tropical plants as you walk through the farm.'],
                ['Seasonal tasting', 'Taste suitable spice, fruit or coconut products that are naturally available during your visit.'],
                ['Private hotel return', 'After the farm visit, meet your driver for the return journey to your hotel.'],
            ], 'title', 'description');

            DB::table('tour_faqs')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_faqs', $tour->id, [
                ['Is this a private tour?', 'Yes. The transfer and farm experience are arranged privately for your confirmed group.'],
                ['Is lunch included?', 'No. Lunch is not included in the standard half-day package. A Swahili lunch or cooking experience can be added before confirmation.'],
                ['Are tastings and entrance fees included?', 'Yes. Farm entrance and seasonal spice, fruit or coconut tasting are included when available. The selection changes naturally during the year.'],
                ['Do I have to buy spices?', 'No. You may have an opportunity to buy local products, but purchasing is entirely optional.'],
                ['Is the farm suitable for children?', 'Yes. Children can enjoy the interactive walk and tasting with adult supervision. Share their ages when requesting the tour.'],
                ['What should I bring?', 'Wear comfortable closed or sturdy shoes and bring sun protection and insect repellent, especially after rain.'],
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
