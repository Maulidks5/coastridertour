<?php

namespace Database\Seeders;

class CoastRiderStoneTownPrisonPricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('stone-town-prison-island', [
            'max_guests' => 10,
            'rates' => [220, 130, 120, 105, 55],
            'details' => [
                'title' => 'Stone Town & Prison Island Tour',
                'excerpt' => 'Explore Stone Town’s heritage and visit Prison Island’s giant tortoises during one privately guided experience with hotel transfer and boat.',
                'description' => "Begin with private hotel pickup and explore UNESCO-listed Stone Town with a knowledgeable local guide. Walk through its narrow streets, carved doors, market atmosphere and selected historic landmarks before boarding a private boat from the waterfront.\n\nCross to Prison Island for a guided visit to its historic sites and giant Aldabra tortoise sanctuary. The activity order may change according to sea conditions, opening hours, traffic and the most practical pickup route.",
                'duration' => 'Full Day',
                'location' => 'Stone Town & Prison Island',
                'pickup_details' => 'Private return pickup is included from covered South and South-East Coast hotels. Share your exact hotel when booking. Stone Town, North, North-East and other pickup areas may receive a lower or adjusted transfer rate before payment.',
                'meta_title' => 'Private Stone Town & Prison Island Tour | Coast Rider Tour',
                'meta_description' => 'Book a private Stone Town and Prison Island tour with hotel transfer, local guide, private boat, island entrance and conservation fees included.',
            ],
            'included' => [
                'Private return hotel transfer from covered pickup areas',
                'Professional local Stone Town and island guide',
                'Privately guided Stone Town heritage walk',
                'Private return boat crossing to Prison Island',
                'Prison Island entrance and applicable conservation fees',
                'Guided historic-island and giant-tortoise sanctuary visit',
                'Applicable confirmed Stone Town itinerary fees',
                'Drinking water, government taxes and service charges',
            ],
            'excluded' => [
                'Lunch, snacks and additional drinks',
                'Optional museums not listed in the confirmed itinerary',
                'Snorkeling equipment unless confirmed before the tour',
                'Tips, personal purchases and unconfirmed pickup supplements',
            ],
        ], [
            ['Is hotel pickup included?', 'Private return pickup is included from covered South and South-East Coast hotels. Share your hotel to confirm the pickup arrangements.'],
            ['Are the boat and entrance fees included?', 'The private return boat, Prison Island entrance and applicable fees for the confirmed Stone Town itinerary are included.'],
            ['Is lunch included?', 'Lunch and snacks are separate from the standard package.'],
            ['Can the tour order change?', 'The guide may adjust the order around sea conditions, opening hours and your pickup location.'],
        ]);
    }
}
