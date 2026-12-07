<?php

namespace Database\Seeders;

class CoastRiderMnembaPricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('mnemba-island', [
            'max_guests' => 12,
            'rates' => [220, 155, 130, 110, 55],
            'details' => [
                'title' => 'Mnemba Atoll Snorkeling Tour',
                'excerpt' => 'Travel by speedboat from Matemwe and snorkel over the coral reefs surrounding Mnemba Atoll with a professional guide.',
                'description' => "Depart by speedboat from Matemwe Beach for guided snorkeling in the reef waters around Mnemba Atoll. Look for tropical fish, coral and seasonal marine life while following the captain’s safety and conservation guidance.\n\nThe standard rate includes speedboat transport from the departure beach, snorkeling equipment and guide. Hotel transfer to Matemwe, lunch and drinks are not included. Landing on privately owned Mnemba Island is not permitted.",
                'pickup_details' => 'Meet at the confirmed Matemwe Beach departure point. Optional hotel transfer can be quoted separately.',
                'meta_title' => 'Mnemba Atoll Speedboat Snorkeling Tour | Coast Rider',
                'meta_description' => 'Snorkel around Mnemba Atoll with speedboat transport from Matemwe, equipment and professional guide included.',
            ],
            'highlights' => ['Snorkel around the world-known Mnemba Atoll reefs', 'Look for tropical fish, coral and seasonal turtles', 'Explore a protected marine area responsibly', 'Travel by speedboat from Matemwe Beach', 'Snorkel with a professional local guide'],
            'included' => ['Speedboat transport from Matemwe Beach', 'Mask, snorkel, fins and life jacket', 'Professional snorkeling guide'],
            'excluded' => ['Hotel transfer to and from Matemwe', 'Lunch and drinks', 'Landing on privately owned Mnemba Island', 'Personal expenses and tips'],
            'itinerary' => [['Matemwe check-in', 'Meet the captain and guide at the confirmed beach point.'], ['Safety briefing', 'Check equipment and receive snorkeling guidance.'], ['Speedboat journey', 'Travel towards suitable Mnemba-area reef locations.'], ['Guided snorkeling', 'Explore reefs selected around weather, tide and visibility.'], ['Return to Matemwe', 'Travel back to the departure beach.']],
        ], [
            ['Is hotel transfer included?', 'Meet at the confirmed departure point at Matemwe Beach. Hotel transfer can be quoted separately.'],
            ['Are lunch and drinks included?', 'Lunch and drinks are separate from the standard snorkeling package.'],
            ['Can we land on Mnemba Island?', 'The island is privately owned. The trip takes place in the surrounding reef waters.'],
            ['Are dolphin sightings guaranteed?', 'Wildlife sightings depend on conditions. The guide follows local safety and conservation guidance.'],
        ]);
    }
}
