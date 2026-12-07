<?php

namespace Database\Seeders;

class CoastRiderStoneTownSpicePricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('stone-town-spice-tour', [
            'max_guests' => 10,
            'rates' => [185, 110, 85, 70, 35],
            'details' => [
                'title' => 'Stone Town & Spice Farm Tour',
                'excerpt' => 'Combine Stone Town’s heritage with an interactive spice-farm visit during one privately guided full-day cultural experience.',
                'description' => "Begin with private hotel pickup and discover UNESCO-listed Stone Town with a knowledgeable local guide. Walk through its narrow streets, carved doors, market atmosphere and selected historic landmarks before travelling privately to a working spice farm.\n\nAt the farm, see, smell and taste seasonal spices, fruits and useful tropical plants while learning about their traditional uses. The activity order may change with opening hours, traffic, seasonal availability and your confirmed pickup location.",
                'duration' => 'Full Day',
                'location' => 'Stone Town & Zanzibar Spice Farms',
                'pickup_details' => 'Private return pickup is included from covered South and South-East Coast hotels. Share your exact hotel when booking. Stone Town, North, North-East and other pickup areas may receive a lower or adjusted transfer rate before payment.',
                'meta_title' => 'Private Stone Town & Spice Farm Tour | Coast Rider Tour',
                'meta_description' => 'Book a private Stone Town and Spice Farm tour with hotel transport, professional guides, entrance fees and seasonal tasting included.',
            ],
            'included' => [
                'Private return hotel transfer from covered pickup areas',
                'Private air-conditioned transport between activities',
                'Professional local Stone Town guide and spice-farm host',
                'Privately guided Stone Town heritage walk',
                'Applicable entrance fees on the confirmed itinerary',
                'Guided spice-farm walk with seasonal tasting',
                'Drinking water, government taxes and service charges',
            ],
            'excluded' => [
                'Lunch, cooking class and additional drinks',
                'Freddie Mercury Museum or attractions not confirmed in the itinerary',
                'Spices, souvenirs and other personal purchases',
                'Tips and unconfirmed pickup supplements',
            ],
        ], [
            ['Is hotel pickup included?', 'Private return pickup is included from covered South and South-East Coast hotels. Share your hotel to confirm the pickup arrangements.'],
            ['Are entrance fees included?', 'Spice-farm entrance and applicable fees for sites on the confirmed Stone Town itinerary are included.'],
            ['Is lunch included?', 'Lunch is separate. A Swahili lunch or cooking experience can be arranged before confirmation.'],
            ['Can the tour order change?', 'The guide may adjust the order around traffic, opening hours and your pickup location.'],
        ]);
    }
}
