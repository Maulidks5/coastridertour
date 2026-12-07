<?php

namespace Database\Seeders;

class CoastRiderPrisonIslandPricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('prison-island', [
            'max_guests' => 20,
            'rates' => [140, 100, 82, 70, 35],
            'details' => [
                'title' => 'Prison Island & Giant Tortoises Tour',
                'excerpt' => 'Cross from Stone Town by boat, learn about Prison Island’s history and visit its Aldabra giant tortoise sanctuary.',
                'description' => "Travel by boat from the Stone Town coast to Prison Island with a local guide. Learn about the island’s history, visit the giant Aldabra tortoise sanctuary and enjoy available beach or swimming time when conditions allow.\n\nThe standard rate includes return boat transport, island entrance and guide. Hotel transfer, lunch, drinks and tips are not included.",
                'pickup_details' => 'Meet at the confirmed Stone Town boat departure point. Optional hotel transfer can be added separately.',
                'meta_title' => 'Prison Island & Giant Tortoises Tour | Coast Rider',
                'meta_description' => 'Visit Prison Island by return boat with entrance fee, local guide, island history and Aldabra giant tortoise sanctuary included.',
            ],
            'highlights' => ['See and photograph Aldabra giant tortoises', 'Learn about Prison Island with a local guide', 'Enjoy swimming or beach time when conditions allow', 'Take a scenic boat ride from the Stone Town coast'],
            'included' => ['Return boat trip', 'Prison Island entrance fee', 'Professional local guide', 'Giant-tortoise sanctuary visit'],
            'excluded' => ['Hotel pickup and return transfer', 'Lunch and drinks', 'Personal expenses and tips'],
            'itinerary' => [['Stone Town departure', 'Meet the crew and receive a boat-safety briefing.'], ['Boat crossing', 'Travel across to Prison Island.'], ['Guided island visit', 'Learn about the history and visit the tortoise sanctuary.'], ['Free time', 'Swim or relax near the beach when local conditions permit.'], ['Return crossing', 'Travel back to the Stone Town coast.']],
        ], [
            ['Is hotel transfer included?', 'Meet at the confirmed Stone Town boat departure point. Hotel transport can be quoted separately.'],
            ['Are lunch and drinks included?', 'Lunch and drinks are separate from the standard tour.'],
            ['Are boat transport and island entrance included?', 'Yes. The rate includes the return boat trip, Prison Island entrance, and a local guide.'],
            ['Can we swim?', 'Swimming may be possible when weather and sea conditions allow.'],
        ]);
    }
}
