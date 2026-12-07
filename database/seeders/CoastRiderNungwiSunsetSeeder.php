<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderNungwiSunsetSeeder extends Seeder
{
    private const COVER = '/images/tours/nungwi-turtles-sunset/cover.webp';

    private const GALLERY = [
        ['/images/tours/nungwi-turtles-sunset/gallery/nungwi-turtle.webp', 'Sea turtles swimming in clear water at Nungwi, Zanzibar', 1],
        ['/images/tours/nungwi-turtles-sunset/gallery/sea-turtle.webp', 'Sea turtle gliding through clear tropical water', 2],
        ['/images/tours/nungwi-turtles-sunset/gallery/nungwi-beach.webp', 'White sand and turquoise water along Nungwi Beach', 3],
        ['/images/tours/nungwi-turtles-sunset/gallery/dhow-beach.webp', 'Traditional wooden boat resting off a Zanzibar beach', 4],
        ['/images/tours/nungwi-turtles-sunset/gallery/sunset-shore.webp', 'Golden sunset and boats along Zanzibar’s northern coast', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = \App\Models\TourCategory::query()->where('slug', 'ocean-islands')->firstOrFail();
            $tour = \App\Models\Tour::query()->firstOrNew(
                ['slug' => 'nungwi-turtles-sunset'],
                [
                    'tour_category_id' => $category->id,
                    'experience_type' => 'zanzibar_tour',
                    'title' => 'Nungwi Turtles & Private Sunset Dhow',
                    'cover_image_path' => self::COVER,
                    'price' => 0,
                    'currency' => 'USD',
                    'shared_available' => false,
                    'private_available' => true,
                    'large_group_quote' => true,
                    'is_published' => true,
                    'sort_order' => 92,
                ],
            );

            $tour->fill([
                'title' => 'Nungwi Turtles & Private Sunset Dhow',
                'cover_image_path' => self::COVER,
                'excerpt' => 'Visit a confirmed Nungwi turtle sanctuary, enjoy the north coast and finish with a private traditional dhow cruise at sunset.',
                'description' => "Travel privately to Nungwi for a carefully arranged visit to a confirmed turtle sanctuary operating under its current visitor and animal-welfare rules. Learn about the turtles and the venue with a local host, then enjoy agreed free time around Zanzibar’s northern coast before the evening sailing.\n\nBoard a private traditional dhow with a local crew for coastal views, seasonal fruit and refreshments as daylight fades. Permitted turtle interaction, sunset visibility, departure time and the sailing route depend on venue rules, weather and sea conditions and cannot be guaranteed.",
                'duration' => 'Full Day',
                'location' => 'Nungwi, North Zanzibar',
                'pickup_details' => 'Private return hotel transfer is included from covered Zanzibar pickup areas. Share your exact hotel when requesting the tour so the afternoon pickup, sanctuary visit, sunset departure and any remote-area supplement can be confirmed.',
                'meta_title' => 'Nungwi Turtles & Private Sunset Dhow Tour | Coast Rider',
                'meta_description' => 'Explore Nungwi with private hotel transfer, a confirmed turtle sanctuary visit and a private traditional dhow cruise with sunset refreshments.',
            ])->save();

            $this->replaceLabels('tour_highlights', $tour->id, [
                'Visit a confirmed Nungwi turtle sanctuary',
                'Learn about turtles with a local sanctuary host',
                'Enjoy agreed free time on Zanzibar’s north coast',
                'Sail privately on a traditional dhow near sunset',
                'Relax with seasonal fruit and refreshments onboard',
            ]);

            DB::table('tour_inclusions')->where('tour_id', $tour->id)->delete();
            $this->insertInclusions($tour->id, [
                'Private return hotel transfer from covered pickup areas',
                'Entrance to the confirmed Nungwi turtle sanctuary',
                'Local sanctuary host or guide support',
                'Agreed free time around Nungwi’s coast',
                'Private traditional sunset dhow with local boat crew',
                'Life jackets and onboard safety briefing',
                'Seasonal tropical fruit, drinking water and soft drinks',
                'Government taxes and service charges',
            ], [
                'Guaranteed touching, feeding or swimming with turtles',
                'Guaranteed sunset visibility or a fixed sailing route',
                'Lunch, alcoholic drinks and optional beach activities',
                'Remote-area transfer supplements, personal purchases, tips and insurance',
            ]);

            DB::table('tour_itinerary_items')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_itinerary_items', $tour->id, [
                ['Private hotel pickup', 'Meet your driver at the confirmed hotel reception and travel privately to Zanzibar’s northern coast.'],
                ['Turtle sanctuary visit', 'Meet a local host, learn about the turtles and follow the confirmed venue’s current visitor and animal-welfare rules.'],
                ['Nungwi coast free time', 'Enjoy agreed time for the beach, village atmosphere or refreshments at your own expense before the sailing.'],
                ['Dhow briefing and boarding', 'Meet the local crew, receive safety guidance and board the private traditional dhow when conditions permit.'],
                ['Sunset sailing', 'Enjoy coastal views, seasonal fruit and refreshments along the safe route selected by the captain.'],
                ['Private hotel return', 'Return to shore after the cruise and meet your driver for the arranged evening transfer.'],
            ], 'title', 'description');

            DB::table('tour_faqs')->where('tour_id', $tour->id)->delete();
            $this->insertPairs('tour_faqs', $tour->id, [
                ['Is this a private tour?', 'Yes. The return transfer and traditional dhow are arranged privately for your confirmed group of up to eight guests.'],
                ['Can we swim with or touch the turtles?', 'This cannot be promised. Any feeding, touching or water interaction depends entirely on the confirmed sanctuary’s current rules and animal-welfare guidance.'],
                ['Is the sanctuary entrance included?', 'Yes. Entrance to the sanctuary confirmed for your booking is included in the package price.'],
                ['Is the sunset dhow private?', 'Yes. The published package includes a traditional dhow reserved for your confirmed group, subject to boat availability and safe sea conditions.'],
                ['Is a clear sunset guaranteed?', 'No. The sailing is planned around sunset, but visibility and colours depend on cloud, weather and sea conditions.'],
                ['What happens if the dhow cannot sail?', 'The captain may adjust, postpone or cancel the sailing in unsafe conditions. We will explain the available rescheduling or recoverable-service option.'],
                ['Is lunch included?', 'No. Lunch is not included in the standard package. It can be arranged separately or purchased during the agreed Nungwi free time.'],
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
