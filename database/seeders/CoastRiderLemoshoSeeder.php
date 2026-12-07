<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\TourCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderLemoshoSeeder extends Seeder
{
    private const COVER = '/images/tours/kilimanjaro-lemosho-route/cover.webp';

    private const GALLERY = [
        ['/images/tours/kilimanjaro-lemosho-route/gallery/western-rainforest.webp', 'Lush rainforest scenery on Kilimanjaro’s lower western slopes', 1],
        ['/images/tours/kilimanjaro-lemosho-route/gallery/shira-plateau-trail.webp', 'Wide high-altitude trail across Kilimanjaro’s plateau landscape', 2],
        ['/images/tours/kilimanjaro-lemosho-route/gallery/lemosho-tented-camp.webp', 'Tented mountain camp during a Kilimanjaro expedition', 3],
        ['/images/tours/kilimanjaro-lemosho-route/gallery/mountain-guides.webp', 'Two trekkers prepared for cold conditions on Mount Kilimanjaro', 4],
        ['/images/tours/kilimanjaro-lemosho-route/gallery/summit-team.webp', 'Climbing team crossing the snowy summit zone of Kilimanjaro', 5],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $category = TourCategory::query()->where('slug', 'kilimanjaro-treks')->firstOrFail();
            $tour = Tour::query()->firstOrNew(['slug' => 'kilimanjaro-lemosho-route'], [
                'tour_category_id' => $category->id,
                'experience_type' => 'kilimanjaro',
                'price' => 0,
                'currency' => 'USD',
                'private_available' => true,
                'shared_available' => false,
                'large_group_quote' => true,
                'is_published' => true,
                'sort_order' => 4,
            ]);
            $content = [
                'details' => [
                    'title' => '8-Day Kilimanjaro Lemosho Route',
                    'excerpt' => 'Approach Kilimanjaro from the west, crossing the Shira Plateau on an eight-day trek with seven nights in mountain tents.',
                    'description' => 'Start in the western rainforest before crossing the Shira Plateau and joining the southern circuit near Barranco. The eight-day schedule allows time to adjust to the altitude before reaching Barafu. A summit attempt depends on conditions and your guide’s assessment.',
                    'duration' => '8 Days / 7 Nights',
                    'location' => 'Lemosho Route, Mount Kilimanjaro',
                    'difficulty' => 'Challenging',
                    'pickup_details' => 'Share your hotel or arrival point so the proposal can confirm transfers via Londorossi Gate and from Mweka Gate.',
                    'meta_title' => '8-Day Kilimanjaro Lemosho Route | Coast Rider',
                    'meta_description' => 'Request a guided eight-day Lemosho trek with tented accommodation on Kilimanjaro and descent via Mweka.',
                ],
                'highlights' => ['Seven nights in mountain tents', 'Western rainforest, Shira Plateau and Lava Tower', 'Guided summit attempt when conditions allow'],
                'included' => [
                    'Licensed mountain guides and required support crew',
                    'Park, conservation and rescue fees listed in the confirmed quote',
                    'Seven nights of tented mountain accommodation',
                    'Meals and treated drinking water on the mountain',
                    'Gate transfers listed in the confirmed itinerary',
                ],
                'itinerary' => [
                    ['Day 1 · Londorossi Gate to Mti Mkubwa', 'Complete park entry and hike through the western rainforest to the first camp.'],
                    ['Day 2 · Mti Mkubwa to Shira 1', 'Leave the rainforest and travel across heathland toward the Shira Plateau.'],
                    ['Day 3 · Shira Plateau to Moir Hut', 'Cross the plateau toward Moir Hut and follow your guide’s plan for acclimatisation.'],
                    ['Day 4 · Moir Hut to Barranco via Lava Tower', 'Ascend toward Lava Tower before descending to Barranco for the night.'],
                    ['Day 5 · Barranco to Karanga', 'Cross the Barranco Wall with your guide and continue to Karanga Camp.'],
                    ['Day 6 · Karanga to Barafu', 'Continue to Barafu Camp and prepare for the summit attempt.'],
                    ['Day 7 · Summit attempt and descent', 'If cleared by your guide, attempt Uhuru Peak and descend to Mweka Camp.'],
                    ['Day 8 · Mweka Camp to Mweka Gate', 'Descend through the forest and meet your driver at the gate.'],
                ],
                'faqs' => [
                    ['Where do we sleep?', 'The Lemosho itinerary uses tents at designated mountain camps. Equipment details are confirmed in your proposal.'],
                    ['How does the route allow time to acclimatise?', 'The itinerary includes overnights on the western approach and southern circuit before reaching Barafu.'],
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
