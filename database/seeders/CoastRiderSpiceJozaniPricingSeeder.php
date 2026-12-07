<?php

namespace Database\Seeders;

class CoastRiderSpiceJozaniPricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('spice-jozani-forest', [
            'max_guests' => 10,
            'rates' => [175, 100, 80, 65, 35],
            'details' => [
                'title' => 'Spice Farm & Jozani Forest Tour',
                'excerpt' => 'Discover Zanzibar’s spice-growing heritage and protected red-colobus habitat during one privately arranged nature experience.',
                'description' => "Begin with private hotel pickup and explore a working spice farm with a local host. See, smell and taste seasonal spices, fruits and useful tropical plants while learning about their traditional uses and Zanzibar's spice heritage.\n\nContinue privately to Jozani Chwaka Bay National Park for a walk with the required park guide. Explore suitable forest trails, look for endemic Zanzibar red colobus monkeys and visit the mangrove boardwalk when access allows. Wildlife sightings cannot be guaranteed.",
                'duration' => 'Full Day',
                'location' => 'Zanzibar Spice Farms & Jozani Forest',
                'pickup_details' => 'Private return pickup is included from covered South and South-East Coast hotels. Share your exact hotel when booking. Stone Town, North, North-East and other pickup areas may receive a lower or adjusted transfer rate before payment.',
                'meta_title' => 'Private Spice Farm & Jozani Forest Tour | Coast Rider Tour',
                'meta_description' => 'Book a private Spice Farm and Jozani Forest tour with hotel transfer, farm tasting, national park entrance and local guides included.',
            ],
            'included' => [
                'Private return hotel transfer from covered pickup areas',
                'Private air-conditioned transport between activities',
                'Professional spice-farm host and required Jozani park guide',
                'Spice-farm entrance and guided seasonal plant walk',
                'Seasonal spice, fruit and coconut tasting when available',
                'Jozani National Park entrance fee',
                'Guided red-colobus forest and mangrove walk when accessible',
                'Drinking water, government taxes and service charges',
            ],
            'excluded' => [
                'Lunch, cooking class and additional drinks',
                'Guaranteed wildlife sightings or interaction',
                'Spices, souvenirs and other personal purchases',
                'Tips and unconfirmed pickup supplements',
            ],
        ], [
            ['Is hotel pickup included?', 'Private return pickup is included from covered South and South-East Coast hotels. Share your hotel for a confirmed pickup arrangement.'],
            ['Are both activity entrance fees included?', 'Yes. Spice-farm entry and Jozani National Park entrance, including the required park guide, are included.'],
            ['Is lunch included?', 'Lunch is separate. A Swahili lunch or cooking experience can be arranged before confirmation.'],
            ['Are red colobus sightings guaranteed?', 'The monkeys are free-ranging and sightings depend on conditions.'],
        ]);
    }
}
