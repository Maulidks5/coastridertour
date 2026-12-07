<?php

namespace Database\Seeders;

class CoastRiderPrisonNakupendaPricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('prison-island-nakupenda', [
            'max_guests' => 20,
            'rates' => [310, 220, 180, 155, 78],
            'details' => [
                'title' => 'Prison Island & Nakupenda Sandbank Trip',
                'excerpt' => 'Meet Prison Island’s giant tortoises, snorkel and swim at Nakupenda, and enjoy a seafood lunch with tropical fruit.',
                'description' => "Depart by boat from the Stone Town coast for a guided Prison Island visit and its Aldabra giant tortoise sanctuary. Continue to Nakupenda Sandbank for swimming, snorkeling and a freshly prepared seafood lunch with tropical fruit.\n\nThe standard rate includes boat transport, Prison Island entrance, guide, snorkeling equipment, seafood lunch and fruit. Hotel transfer, alcoholic drinks and tips are not included.",
                'pickup_details' => 'Meet at the confirmed Stone Town boat point. Optional hotel transfer can be quoted separately.',
                'meta_title' => 'Prison Island & Nakupenda Trip with Lunch | Coast Rider',
                'meta_description' => 'Visit Prison Island and Nakupenda with boat, entrance, guide, snorkeling equipment, seafood lunch and tropical fruit included.',
            ],
            'highlights' => ['Visit Prison Island’s giant tortoises', 'Swim and snorkel at Nakupenda Sandbank', 'Enjoy freshly prepared seafood lunch', 'Taste seasonal tropical fruit', 'Use standard snorkeling equipment provided'],
            'included' => ['Boat trip for the combined itinerary', 'Prison Island entrance fee', 'Professional local guide', 'Mask, snorkel, fins and life jacket', 'Seafood lunch', 'Seasonal tropical fruit'],
            'excluded' => ['Hotel pickup and return transfer', 'Alcoholic and additional drinks', 'Personal expenses and tips'],
            'itinerary' => [['Stone Town departure', 'Meet the guide and crew at the confirmed boat point.'], ['Prison Island', 'Explore the island and giant-tortoise sanctuary.'], ['Nakupenda Sandbank', 'Continue for swimming and snorkeling when conditions permit.'], ['Seafood lunch', 'Enjoy the included meal and tropical fruit.'], ['Return crossing', 'Travel back to the Stone Town coast.']],
        ], [
            ['Where do we meet?', 'Meet at the confirmed Stone Town boat departure point. Hotel transport can be quoted separately.'],
            ['Is lunch included?', 'Seafood lunch and seasonal tropical fruit are included. Share dietary needs in advance.'],
            ['Are the island entrance and snorkeling equipment included?', 'Yes. Prison Island entrance, a mask, snorkel, fins and life jacket are included.'],
            ['Can the schedule change?', 'The crew may adjust sandbank access and timing according to tides, weather and sea conditions.'],
        ]);
    }
}
