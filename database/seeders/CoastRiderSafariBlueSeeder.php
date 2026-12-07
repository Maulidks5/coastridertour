<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderSafariBlueSeeder extends Seeder
{
    private const COVER = '/images/tours/safari-blue/cover.webp';

    private const GALLERY = [
        ['/images/tours/safari-blue/gallery/dhow-red-sail.webp', 'Traditional Zanzibar dhow resting on white sand', 1],
        ['/images/tours/safari-blue/gallery/dhow-beach.webp', 'Traditional dhow beside a quiet Zanzibar sandbank', 2],
        ['/images/tours/safari-blue/gallery/aerial-shore.webp', 'Aerial view of a dhow and clear turquoise Zanzibar water', 3],
        ['/images/tours/safari-blue/gallery/snorkeling.webp', 'Snorkeling in the clear shallow waters of Zanzibar', 4],
        ['/images/tours/safari-blue/gallery/seafood.webp', 'Zanzibar seafood lunch served during an island experience', 5],
        ['/images/tours/safari-blue/gallery/turquoise-beach.webp', 'Turquoise Indian Ocean water along the Zanzibar coast', 6],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $tour = DB::table('tours')->where('slug', 'safari-blue')->lockForUpdate()->first();

            if (! $tour) {
                throw new \RuntimeException('The Safari Blue tour must exist before its content is imported.');
            }

            DB::table('tours')->where('id', $tour->id)->update([
                'title' => 'Safari Blue Dhow Adventure',
                'cover_image_path' => self::COVER,
                'excerpt' => 'Explore Menai Bay by traditional dhow with guided snorkeling, a natural sandbank, tropical fruit and a seafood BBQ lunch.',
                'description' => "Leave your hotel by private transfer for Fumba, where the local crew welcomes you aboard the shared Safari Blue dhow experience. Spend the day exploring the protected waters of Menai Bay with guided snorkeling, swimming and a natural sandbank stop selected around the tide and sea conditions.\n\nThe day normally continues towards Kwale Island for its coastal scenery, lagoon and ancient baobab area, followed by a freshly prepared seafood BBQ lunch, seasonal tropical fruit and refreshments. The exact order of stops can change for safety, weather and tide conditions, while the core Safari Blue experience remains the same.",
                'duration' => 'Full Day with Lunch',
                'location' => 'Fumba & Menai Bay, Zanzibar',
                'pickup_details' => 'Private return pickup is included from covered South and South-East Coast hotels. Share your exact hotel when requesting the tour. Stone Town, North, North-East and other pickup areas may require a confirmed transfer supplement.',
                'meta_title' => 'Safari Blue Zanzibar Dhow Tour with Lunch | Coast Rider',
                'meta_description' => 'Plan an all-inclusive Safari Blue dhow day with private hotel transfer, Menai Bay snorkeling, sandbank time, seafood BBQ lunch and local crew.',
                'updated_at' => now(),
            ]);

            $this->replaceItems('tour_highlights', $tour->id, [
                'Traditional dhow journey through protected Menai Bay',
                'Guided snorkeling with equipment provided',
                'Natural sandbank swimming and relaxation',
                'Kwale Island lagoon and ancient baobab area when conditions allow',
                'Fresh seafood BBQ lunch and tropical fruit',
            ]);

            DB::table('tour_inclusions')->where('tour_id', $tour->id)->delete();

            $included = [
                'Private return hotel transfer from covered South and South-East Coast areas',
                'Shared Safari Blue dhow and boat experience with local crew',
                'Professional local guide and snorkeling assistance',
                'Mask, snorkel, fins and life jacket',
                'Seafood BBQ lunch with a confirmed dietary alternative on request',
                'Seasonal tropical fruit, drinking water and soft drinks',
                'Applicable conservation, activity and government fees',
            ];
            $excluded = [
                'Private boat exclusivity unless confirmed in your quote',
                'Transfer supplements outside the covered pickup zone',
                'Alcoholic drinks, personal purchases and optional activities',
                'Travel insurance, tips and gratuities',
            ];

            foreach ($included as $index => $label) {
                DB::table('tour_inclusions')->insert([
                    'tour_id' => $tour->id,
                    'label' => $label,
                    'is_included' => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            foreach ($excluded as $index => $label) {
                DB::table('tour_inclusions')->insert([
                    'tour_id' => $tour->id,
                    'label' => $label,
                    'is_included' => false,
                    'sort_order' => count($included) + $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('tour_itinerary_items')->where('tour_id', $tour->id)->delete();
            $itinerary = [
                ['Private hotel pickup', 'Meet your driver at the confirmed hotel reception and travel to the Fumba departure area.'],
                ['Crew welcome and departure', 'Meet the local crew, receive a safety briefing and begin the Menai Bay dhow experience.'],
                ['Snorkeling and sandbank', 'Enjoy guided snorkeling, swimming and a sandbank stop selected according to tide and sea conditions.'],
                ['Kwale Island and lunch', 'Visit the suitable island area and enjoy a seafood BBQ lunch, tropical fruit and refreshments.'],
                ['Return to your hotel', 'Sail back to Fumba and continue by private vehicle to the confirmed hotel.'],
            ];
            foreach ($itinerary as $index => [$title, $description]) {
                DB::table('tour_itinerary_items')->insert([
                    'tour_id' => $tour->id,
                    'time_label' => null,
                    'title' => $title,
                    'description' => $description,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('tour_faqs')->where('tour_id', $tour->id)->delete();
            $faqs = [
                ['Is the Safari Blue boat private?', 'The published package includes a private hotel transfer and the shared Safari Blue dhow experience. A private boat can be quoted separately.'],
                ['Is lunch included?', 'Yes. A seafood BBQ lunch, seasonal tropical fruit and refreshments are included. Share allergies or dietary requirements before confirmation.'],
                ['Is snorkeling equipment provided?', 'Yes. Standard mask, snorkel, fins and a life jacket are included. Tell us about non-swimmers, children or equipment concerns in advance.'],
                ['Can children join?', 'Yes, with a responsible adult. Share every child’s age so we can confirm the correct rate and safe arrangements.'],
                ['Can weather or tides change the itinerary?', 'Yes. Stops and their order may change with tide, wind, sea conditions and safety guidance, while the core experience remains the same.'],
                ['What should I bring?', 'Bring swimwear, a towel, reef-safe sun protection, suitable footwear and a waterproof bag for personal items.'],
            ];
            foreach ($faqs as $index => [$question, $answer]) {
                DB::table('tour_faqs')->insert([
                    'tour_id' => $tour->id,
                    'question' => $question,
                    'answer' => $answer,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach (self::GALLERY as [$path, $alt, $order]) {
                DB::table('tour_images')->updateOrInsert(
                    ['tour_id' => $tour->id, 'path' => $path],
                    ['alt_text' => $alt, 'sort_order' => $order, 'updated_at' => now(), 'created_at' => now()],
                );
            }
        });
    }

    /** @param array<int, string> $labels */
    private function replaceItems(string $table, int $tourId, array $labels): void
    {
        DB::table($table)->where('tour_id', $tourId)->delete();

        foreach ($labels as $index => $label) {
            DB::table($table)->insert([
                'tour_id' => $tourId,
                'label' => $label,
                'sort_order' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
