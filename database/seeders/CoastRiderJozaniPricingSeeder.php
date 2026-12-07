<?php

namespace Database\Seeders;

class CoastRiderJozaniPricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('jozani-forest', [
            'max_guests' => 15,
            'rates' => [160, 115, 95, 80, 40],
            'details' => [
                'title' => 'Jozani Forest Walking Tour',
                'excerpt' => 'Look for endemic red colobus monkeys, explore the mangrove boardwalk and learn about Jozani with an expert nature guide.',
                'description' => "Travel to Jozani Chwaka Bay National Park for a guided nature walk through Zanzibar’s best-known protected forest. Look for endemic red colobus monkeys and other wildlife, then explore the mangrove ecosystem when the boardwalk is accessible.\n\nThe rate includes hotel transfer, park entrance and an expert guide. Lunch, drinks and tips are not included. Wildlife is free-ranging, so sightings cannot be guaranteed.",
                'pickup_details' => 'Return hotel transport is included from covered Zanzibar areas. Share your exact hotel so timing and any remote-area adjustment can be confirmed.',
                'meta_title' => 'Jozani Forest Walking Tour & Red Colobus | Coast Rider',
                'meta_description' => 'Explore Jozani Forest with hotel transfer, park entrance, expert nature guide, red colobus habitat and mangrove boardwalk.',
            ],
            'highlights' => ['Look for endangered Zanzibar red colobus monkeys', 'Watch for blue monkeys, bush babies and chameleons', 'Explore the mangrove boardwalk ecosystem', 'Learn from an expert local nature guide', 'Spot seasonal forest birdlife'],
            'included' => ['Return hotel transfer from covered areas', 'Jozani Chwaka Bay National Park entrance', 'Expert local nature guide'],
            'excluded' => ['Lunch and drinks', 'Guaranteed wildlife sightings or interaction', 'Remote-area transfer adjustments, personal expenses and tips'],
            'itinerary' => [['Hotel pickup', 'Meet your driver at the confirmed hotel.'], ['Park arrival', 'Meet the nature guide and receive conservation guidance.'], ['Forest walk', 'Explore suitable habitat and look for free-ranging wildlife.'], ['Mangrove boardwalk', 'Visit the mangrove ecosystem when open and accessible.'], ['Hotel return', 'Rejoin your driver after the guided visit.']],
        ], [
            ['Is hotel transfer included?', 'Yes, from covered Zanzibar pickup areas. Share your hotel name to confirm timing and any remote-area supplement.'],
            ['Are the entrance fee and guide included?', 'Yes. The rate includes national park entrance and a local nature guide.'],
            ['Are red colobus sightings guaranteed?', 'The monkeys are free-ranging and sightings depend on conditions.'],
            ['Is the mangrove boardwalk included?', 'The guide visits the boardwalk when it is open and accessible.'],
        ]);
    }
}
