<?php

namespace Database\Seeders;

use App\Models\Tour;
use Illuminate\Support\Facades\DB;

class CoastRiderNakupendaPricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->applyPricing('nakupenda-sandbank', [
                'max_guests' => 20,
                'rates' => [170, 120, 100, 87, 44],
                'details' => [
                    'title' => 'Nakupenda Sandbank Snorkeling Trip',
                    'duration' => 'Full Day',
                    'excerpt' => 'Cruise to Nakupenda Sandbank for snorkeling, swimming, tropical fruit and relaxed time surrounded by clear ocean water.',
                    'description' => "Depart from the Stone Town coast by boat for Nakupenda Sandbank. Use the provided snorkeling equipment, swim when conditions are suitable and relax on the sandbank while enjoying seasonal tropical fruit.\n\nThe standard rate includes return boat transport, snorkeling equipment and fruit. Hotel transfer, lunch, drinks and tips are not included. Sandbank size and timing change with the tide.",
                    'pickup_details' => 'Meet at the confirmed Stone Town boat departure point. Optional hotel transport can be added separately.',
                    'meta_title' => 'Nakupenda Sandbank Snorkeling Trip | Coast Rider',
                    'meta_description' => 'Visit Nakupenda Sandbank with return boat, snorkeling equipment, swimming time and seasonal tropical fruit included.',
                ],
                'highlights' => ['Snorkel around Nakupenda when visibility permits', 'Look for colourful reef and marine life', 'Taste seasonal tropical fruit', 'Swim and relax on the tidal sandbank', 'Use standard snorkeling equipment provided'],
                'included' => ['Return boat trip', 'Mask, snorkel, fins and life jacket', 'Seasonal tropical fruit'],
                'excluded' => ['Hotel pickup and return transfer', 'Lunch and drinks', 'Personal expenses and tips'],
                'itinerary' => [['Stone Town departure', 'Meet the crew at the confirmed boat point.'], ['Sandbank cruise', 'Travel to Nakupenda according to tide and sea conditions.'], ['Snorkeling and swimming', 'Use the equipment provided when visibility and conditions are suitable.'], ['Fruit and relaxation', 'Enjoy tropical fruit and time on the sandbank.'], ['Return crossing', 'Travel back to the Stone Town coast.']],
            ], [
                ['Is hotel transfer included?', 'Meet at the confirmed Stone Town boat departure point. Hotel transfer can be quoted separately.'],
                ['Is lunch included?', 'Seasonal tropical fruit is included. Lunch and drinks are separate from the standard package.'],
                ['Is snorkeling equipment included?', 'Yes. A mask, snorkel, fins and life jacket are provided.'],
                ['Does the sandbank visit depend on the tide?', 'Yes. Sandbank access and the timing of the trip depend on tide and sea conditions.'],
            ]);

            Tour::query()->where('slug', 'nakupenda-sandbank')->firstOrFail()
                ->images()->where('path', '/images/tours/prison-island-nakupenda/gallery/seafood-lunch.webp')->delete();
        });
    }
}
