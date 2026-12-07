<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderMachameSeeder extends Seeder
{
    private const COVER = '/images/tours/kilimanjaro-machame-route/cover.webp';

    private const GALLERY = [
        ['/images/tours/kilimanjaro-machame-route/gallery/high-altitude-camp.webp', 'Tented high-altitude camp during a Kilimanjaro expedition', 1],
        ['/images/tours/kilimanjaro-machame-route/gallery/alpine-rest.webp', 'Mountain crew member resting in Kilimanjaro’s alpine zone', 2],
        ['/images/tours/kilimanjaro-machame-route/gallery/machame-hiking-team.webp', 'Guided hiking team crossing a rugged Kilimanjaro landscape', 3],
        ['/images/tours/kilimanjaro-machame-route/gallery/summit-sunrise.webp', 'Climber at the snowy Kilimanjaro summit near sunrise', 4],
        ['/images/tours/kilimanjaro-machame-route/gallery/scenic-mountain-trail.webp', 'Hikers ascending a scenic Mount Kilimanjaro trail', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->where('slug', 'kilimanjaro-treks')->firstOrFail();
            $tour = Tour::query()->firstOrNew(['slug' => 'kilimanjaro-machame-route'], [
                'tour_category_id' => $category->id,
                'experience_type' => 'kilimanjaro',
                'price' => 0,
                'currency' => 'USD',
                'private_available' => true,
                'shared_available' => false,
                'large_group_quote' => true,
                'is_published' => true,
                'sort_order' => 3,
            ]);
            $content = [
                'details' => [
                    'title' => '7-Day Kilimanjaro Machame Route',
                    'excerpt' => 'Trek Kilimanjaro’s southern approach via Shira, Barranco and Karanga, with six nights in mountain tents.',
                    'description' => 'Start in the rainforest at Machame Gate, then climb toward Shira before crossing the southern slopes through Barranco and Karanga. The seven-day itinerary spreads the ascent across several camps. Your mountain guide assesses whether conditions and your health allow a summit attempt from Barafu.',
                    'duration' => '7 Days / 6 Nights',
                    'location' => 'Machame Route, Mount Kilimanjaro',
                    'difficulty' => 'Challenging',
                    'pickup_details' => 'Share your hotel or arrival point so the proposal can confirm transfers to Machame Gate and from Mweka Gate.',
                    'meta_title' => '7-Day Kilimanjaro Machame Route | Coast Rider',
                    'meta_description' => 'Request a guided seven-day Machame trek with tented accommodation on Kilimanjaro and descent via Mweka.',
                ],
                'highlights' => ['Six nights in mountain tents', 'Shira, Lava Tower and Barranco', 'Guided summit attempt when conditions allow'],
                'included' => [
                    'Licensed mountain guides and required support crew',
                    'Park, conservation and rescue fees listed in the confirmed quote',
                    'Six nights of tented mountain accommodation',
                    'Meals and treated drinking water on the mountain',
                    'Gate transfers listed in the confirmed itinerary',
                ],
                'itinerary' => [
                    ['Day 1 · Machame Gate to Machame Camp', 'Meet the mountain team and ascend through the rainforest to camp.'],
                    ['Day 2 · Machame Camp to Shira', 'Climb out of the forest and reach the Shira area for the night.'],
                    ['Day 3 · Shira to Barranco via Lava Tower', 'Climb toward Lava Tower before descending to sleep at Barranco.'],
                    ['Day 4 · Barranco to Karanga', 'Follow your guide over the Barranco Wall and continue to Karanga Camp.'],
                    ['Day 5 · Karanga to Barafu', 'Walk to Barafu Camp and prepare for the summit attempt.'],
                    ['Day 6 · Summit attempt and descent', 'If cleared by your guide, attempt Uhuru Peak before descending to Mweka Camp.'],
                    ['Day 7 · Mweka Camp to Mweka Gate', 'Descend through the forest and meet your driver at the gate.'],
                ],
                'faqs' => [
                    ['Where do we sleep?', 'The Machame itinerary uses tents at designated mountain camps. Equipment details are confirmed in your proposal.'],
                    ['How does the route allow time to acclimatise?', 'The itinerary includes separate nights at Shira, Barranco and Karanga before reaching Barafu.'],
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
