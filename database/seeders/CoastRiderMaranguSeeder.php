<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderMaranguSeeder extends Seeder
{
    private const COVER = '/images/tours/kilimanjaro-marangu-route/cover.webp';

    private const GALLERY = [
        ['/images/tours/kilimanjaro-marangu-route/gallery/mawenzi-sunrise.webp', 'Sunrise above Mawenzi during a Mount Kilimanjaro trek', 1],
        ['/images/tours/kilimanjaro-marangu-route/gallery/marangu-trekker.webp', 'Trekker walking toward Mount Kilimanjaro on the Marangu journey', 2],
        ['/images/tours/kilimanjaro-marangu-route/gallery/rocky-alpine-zone.webp', 'Rocky alpine landscape high on Mount Kilimanjaro', 3],
        ['/images/tours/kilimanjaro-marangu-route/gallery/kilimanjaro-ice-cap.webp', 'Kilimanjaro ice cap near the summit zone', 4],
        ['/images/tours/kilimanjaro-marangu-route/gallery/mountain-rest-stop.webp', 'Trekker resting during a guided Kilimanjaro climb', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->where('slug', 'kilimanjaro-treks')->firstOrFail();
            $tour = Tour::query()->firstOrNew(['slug' => 'kilimanjaro-marangu-route'], [
                'tour_category_id' => $category->id,
                'experience_type' => 'kilimanjaro',
                'price' => 0,
                'currency' => 'USD',
                'private_available' => true,
                'shared_available' => false,
                'large_group_quote' => true,
                'is_published' => true,
                'sort_order' => 2,
            ]);
            $content = [
                'details' => [
                    'title' => '6-Day Kilimanjaro Marangu Route',
                    'excerpt' => 'A guided six-day Kilimanjaro trek with shared mountain huts and an acclimatisation day at Horombo.',
                    'description' => 'Follow the Marangu Route from the rainforest to the high slopes of Kilimanjaro. Spend five nights in shared mountain huts and take an extra day at Horombo to adjust to the altitude before continuing to Kibo. Your mountain guide determines whether conditions and your health allow a summit attempt.',
                    'duration' => '6 Days / 5 Nights',
                    'location' => 'Marangu Route, Mount Kilimanjaro',
                    'difficulty' => 'Challenging',
                    'pickup_details' => 'Return transfers between central Moshi and Marangu Gate are included in the confirmed package. Share your starting point for a quote on other transfers.',
                    'meta_title' => '6-Day Kilimanjaro Marangu Route | Coast Rider',
                    'meta_description' => 'Request a guided six-day Kilimanjaro trek via Marangu with mountain hut accommodation and an acclimatisation day at Horombo.',
                ],
                'highlights' => ['Five nights in shared mountain huts', 'Acclimatisation day at Horombo', 'Guided summit attempt when conditions allow'],
                'included' => [
                    'Licensed mountain guides and required support crew',
                    'Park, conservation and rescue fees listed in the confirmed quote',
                    'Five nights in shared mountain huts',
                    'Meals and treated drinking water on the mountain',
                    'Return transfers between central Moshi and Marangu Gate',
                ],
                'itinerary' => [
                    ['Day 1 · Marangu Gate to Mandara', 'Meet your mountain team and climb through the rainforest to Mandara Hut.'],
                    ['Day 2 · Mandara to Horombo', 'Leave the forest and cross open moorland to Horombo Hut.'],
                    ['Day 3 · Acclimatisation at Horombo', 'Spend an extra night at Horombo, with a short acclimatisation walk if your guide advises it.'],
                    ['Day 4 · Horombo to Kibo', 'Cross the high saddle to Kibo Hut and prepare for the summit attempt.'],
                    ['Day 5 · Summit attempt and descent', 'If cleared by your guide, attempt Uhuru Peak before descending to Horombo Hut.'],
                    ['Day 6 · Horombo to Marangu Gate', 'Descend through the rainforest and meet your driver at the gate.'],
                ],
                'faqs' => [
                    ['Where do we sleep?', 'The route uses shared mountain huts at Mandara, Horombo and Kibo.'],
                    ['Is the summit guaranteed?', 'The summit attempt depends on acclimatisation, health, weather and your guide’s safety assessment.'],
                    ['How do I get a price?', 'Send your preferred dates, group size, pickup location and equipment needs for a written quote.'],
                ],
            ];
            $tour->fill($content['details'] + ['cover_image_path' => self::COVER])->save();

            $tour->highlights()->delete();
            foreach ($content['highlights'] as $index => $label) {
                $tour->highlights()->create(['label' => $label, 'sort_order' => $index + 1]);
            }

            $tour->inclusions()->delete();
            foreach ($content['included'] as $index => $label) {
                $tour->inclusions()->create(['label' => $label, 'is_included' => true, 'sort_order' => $index + 1]);
            }

            $tour->itineraryItems()->delete();
            foreach ($content['itinerary'] as $index => [$title, $description]) {
                $tour->itineraryItems()->create(compact('title', 'description') + ['sort_order' => $index + 1]);
            }

            $tour->faqs()->delete();
            foreach ($content['faqs'] as $index => [$question, $answer]) {
                $tour->faqs()->create(compact('question', 'answer') + ['sort_order' => $index + 1]);
            }

            foreach (self::GALLERY as [$path, $alt, $order]) {
                $tour->images()->updateOrCreate(['path' => $path], ['alt_text' => $alt, 'sort_order' => $order]);
            }
        });
    }
}
