<?php

namespace Database\Seeders;

class CoastRiderSpicePrisonStoneTownPricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('spice-prison-stone-town', [
            'max_guests' => 15,
            'rates' => [355, 250, 205, 178, 89],
            'details' => [
                'title' => 'Spice Farm, Prison Island & Stone Town Tour',
                'excerpt' => 'Combine a guided spice farm with lunch, Prison Island’s tortoises and a UNESCO Stone Town heritage walk in one full day.',
                'description' => "Discover three signature Zanzibar experiences in one arranged day. Walk through a spice farm with tasting and spiced-rice lunch, cross by boat to Prison Island and its giant tortoise sanctuary, then explore Stone Town’s UNESCO-listed streets with a local guide.\n\nThe package includes hotel pickup and drop-off, farm entrance and lunch, Prison Island boat and entrance, and Stone Town guide. Drinks, shopping and tips are not included. Activity order depends on hotel location, tide, traffic and opening hours.",
                'pickup_details' => 'Return hotel transport is included from covered Zanzibar areas. Share your exact hotel so pickup time and the most practical activity order can be confirmed.',
                'meta_title' => 'Spice Farm, Prison Island & Stone Town Tour | Coast Rider',
                'meta_description' => 'Combine Spice Farm lunch, Prison Island and Stone Town with hotel transfer, boat, entrance fees and local guides included.',
            ],
            'highlights' => ['Walk through a spice farm with tasting', 'Enjoy spiced-rice lunch and tropical fruit', 'Visit Prison Island’s giant tortoises', 'Explore UNESCO-listed Stone Town with a guide', 'See key heritage areas including the market and historic waterfront'],
            'included' => ['Return hotel pickup and drop-off from covered areas', 'Spice-farm entrance and local guide', 'Traditional spiced-rice lunch and tropical fruit', 'Boat transport to Prison Island', 'Prison Island entrance', 'Professional Stone Town guide'],
            'excluded' => ['Additional and alcoholic drinks', 'Personal shopping and optional attractions', 'Remote-area transfer adjustments and tips'],
            'itinerary' => [['Hotel pickup', 'Begin from the confirmed hotel in the most practical activity order.'], ['Spice farm and lunch', 'Explore the plantation, taste seasonal produce and enjoy spiced rice.'], ['Prison Island', 'Cross by boat and visit the giant-tortoise sanctuary.'], ['Stone Town walk', 'Explore the selected UNESCO heritage areas with a local guide.'], ['Hotel return', 'Meet your driver after the final activity.']],
        ], [
            ['Is hotel transfer included?', 'Return transfer is included from covered areas. Share your hotel name to confirm pickup and any remote-area adjustment.'],
            ['Is lunch included?', 'The package includes traditional spiced rice and seasonal tropical fruit. Share dietary needs in advance.'],
            ['Are the boat and entrance fees included?', 'The Prison Island boat and entrance, spice-farm entrance and local guides are included.'],
            ['Can the activity order change?', 'The order may change with hotel location, tide, traffic and opening hours.'],
        ]);
    }
}
