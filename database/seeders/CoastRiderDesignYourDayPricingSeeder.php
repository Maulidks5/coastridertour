<?php

namespace Database\Seeders;

use App\Models\Tour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoastRiderDesignYourDayPricingSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $tour = Tour::query()->where('slug', 'design-your-day-private-tour')->lockForUpdate()->firstOrFail();
            $tour->update([
                'title' => 'Design Your Day Private Zanzibar Tour',
                'excerpt' => 'Create a practical full-day private Zanzibar itinerary for up to six guests with one clear group price and confirmed inclusions.',
                'description' => "Tell us what your group would most like to experience and our team will create a practical private itinerary around your hotel, available time, opening hours and travel distances. Suitable cultural, village, nature and scenic stops can be combined when they fit comfortably into one day.\n\nThe USD 239 base rate covers one private group of up to six guests. Before payment, we confirm the route, transport, guide and included entrance fees in writing. Premium boat trips, meals and high-cost special activities require an adjusted quotation.",
                'duration' => 'Full Day',
                'location' => 'Zanzibar',
                'price' => 239,
                'shared_available' => false,
                'private_available' => true,
                'private_1_2_price' => 239,
                'private_3_4_price' => 239,
                'private_5_6_price' => 239,
                'private_7_10_price' => null,
                'private_child_supplement' => 0,
                'large_group_quote' => true,
                'pickup_details' => 'Private return pickup is included from covered South and South-East Coast hotels. Share your exact hotel and preferred experiences so we can plan a practical route and confirm any location-based adjustment before payment.',
                'meta_title' => 'Design Your Day Private Zanzibar Tour | Coast Rider',
                'meta_description' => 'Design a private full-day Zanzibar tour for up to six guests with one group price, hotel transport, guide and agreed itinerary fees.',
            ]);

            $tour->inclusions()->delete();
            $included = [
                    'One private group booking for up to six guests',
                    'Private return transport from covered pickup areas',
                    'Professional local guide for the confirmed itinerary',
                    'Route planning and booking coordination',
                    'Entrance fees specifically listed in the confirmation',
                    'Government taxes and service charges',
            ];
            $excluded = [
                    'Premium boat trips, safaris and high-cost special activities unless listed',
                    'Lunch, food and drinks unless confirmed in writing',
                    'Entrance fees not listed in the confirmed itinerary',
                    'Tips, personal purchases and unconfirmed pickup supplements',
            ];
            foreach ([$included, $excluded] as $index => $labels) {
                foreach ($labels as $order => $label) {
                    $tour->inclusions()->create(['label' => $label, 'is_included' => $index === 0, 'sort_order' => $order + 1]);
                }
            }
        });
    }
}
