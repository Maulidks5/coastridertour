<?php

namespace Database\Seeders;

class CoastRiderSafariBluePricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('safari-blue', [
            'max_guests' => 20,
            'rates' => [195, 145, 125, 102, 51],
            'details' => [
                'title' => 'Safari Blue Dhow Adventure',
                'excerpt' => 'Sail through Menai Bay, snorkel over coral reefs, visit a natural sandbank and enjoy a seafood BBQ lunch with tropical fruit.',
                'description' => "Explore Menai Bay on a traditional dhow with an experienced local crew. The day combines guided snorkeling, swimming, a natural sandbank stop and time around Kwale Island when tide and sea conditions allow.\n\nA freshly prepared seafood BBQ lunch and seasonal tropical fruit are included. Hotel transport is not included in the standard rate and can be added after your pickup area is confirmed.",
                'pickup_details' => 'Meet at the confirmed Fumba departure point. Optional return hotel transport can be added after you share your pickup area.',
                'meta_title' => 'Safari Blue Zanzibar Dhow & Snorkeling Tour | Coast Rider',
                'meta_description' => 'Book Safari Blue with a Menai Bay dhow trip, snorkeling equipment, sandbank visit, seafood BBQ lunch, tropical fruit and local guide.',
            ],
            'highlights' => ['Snorkel over Menai Bay coral reefs', 'Swim and relax on a natural sandbank', 'Explore Kwale Island and its green lagoon when accessible', 'Enjoy a seafood BBQ lunch and tropical fruit', 'Sail across clear Indian Ocean waters by dhow'],
            'included' => ['Traditional dhow trip with local crew', 'Mask, snorkel, fins and life jacket', 'Seafood BBQ lunch', 'Seasonal tropical fruit', 'Professional local guide'],
            'excluded' => ['Hotel pickup and return transfer', 'Alcoholic drinks', 'Personal expenses, optional activities and tips'],
            'itinerary' => [['Fumba check-in', 'Meet the crew at the confirmed departure point and receive a safety briefing.'], ['Menai Bay sailing', 'Travel by traditional dhow through the protected bay.'], ['Snorkeling and sandbank', 'Snorkel and swim at suitable locations selected around tide and sea conditions.'], ['Kwale Island and lunch', 'Enjoy island time, seafood BBQ and tropical fruit when access permits.'], ['Return to Fumba', 'Sail back to the departure point after the day’s activities.']],
        ], [
                ['Is hotel transfer included?', 'Meet at the confirmed departure point in Fumba. We can quote hotel transport separately.'],
                ['Is lunch included?', 'Seafood BBQ and seasonal tropical fruit are included. Share any dietary requirements before confirmation.'],
                ['Can the itinerary change?', 'The crew may adjust stops or their order around tide, weather and sea conditions.'],
        ]);
    }
}
