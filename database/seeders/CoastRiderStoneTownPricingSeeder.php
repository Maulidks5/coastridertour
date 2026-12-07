<?php

namespace Database\Seeders;

class CoastRiderStoneTownPricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('stone-town-tour', [
            'max_guests' => 15,
            'rates' => [120, 75, 55, 40, 20],
            'details' => [
                'title' => 'Historic Stone Town Walking Tour',
                'excerpt' => 'Walk through UNESCO-listed Stone Town with a professional local guide and discover its markets, carved doors and heritage landmarks.',
                'description' => "Explore Stone Town on foot with a knowledgeable local guide. Follow narrow historic lanes to Darajani Market, carved Swahili doors and selected heritage landmarks connected to Zanzibar’s trading and cultural history.\n\nThe standard rate includes the professional guide and entrance fees for sites listed in the confirmed itinerary. Hotel transport, lunch, shopping and tips are not included.",
                'pickup_details' => 'Meet your guide at the confirmed Stone Town meeting point. Optional hotel transfer can be added separately.',
                'meta_title' => 'Historic Stone Town Walking Tour | Coast Rider',
                'meta_description' => 'Explore Stone Town with a professional local guide, Darajani Market, carved doors and entrance fees to confirmed heritage sites.',
            ],
            'highlights' => ['Explore with a professional licensed local guide', 'See the Freddie Mercury House exterior and House of Wonders area', 'Visit the former slave-market heritage area', 'Experience Darajani Market and local street life', 'Discover iconic carved Swahili and Zanzibari doors', 'Allow time for optional souvenir shopping'],
            'included' => ['Professional local guide', 'Entrance fees to sites listed in the confirmed itinerary'],
            'excluded' => ['Hotel pickup and return transfer', 'Lunch and drinks', 'Personal shopping and tips'],
            'itinerary' => [['Meet your guide', 'Start at the confirmed Stone Town meeting point.'], ['Markets and historic lanes', 'Walk through Darajani and the surrounding old-town streets.'], ['Heritage landmarks', 'Visit the selected cultural and historical sites included in your route.'], ['Carved doors and waterfront', 'Explore architectural details and finish near a practical central location.']],
        ], [
            ['Where do we meet?', 'Meet your guide at the confirmed Stone Town meeting point. Hotel transfer can be quoted separately.'],
            ['Which entrance fees are included?', 'Entrance fees for the sites listed on your confirmed itinerary are included.'],
            ['Is lunch included?', 'Lunch and drinks are separate from the standard walking tour.'],
            ['Can the walking route be adapted?', 'Share any mobility needs before booking so we can discuss a suitable route and pace.'],
        ]);
    }
}
