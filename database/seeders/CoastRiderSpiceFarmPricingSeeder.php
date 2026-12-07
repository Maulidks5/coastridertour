<?php

namespace Database\Seeders;

class CoastRiderSpiceFarmPricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('spice-tour', [
            'max_guests' => 15,
            'rates' => [135, 90, 70, 60, 30],
            'details' => [
                'title' => 'Zanzibar Spice Farm Tour with Lunch',
                'excerpt' => 'Walk through a Zanzibar spice farm, taste seasonal spices and fruit, and enjoy a traditional spiced-rice lunch.',
                'description' => "Visit a working spice farm with a local guide and discover how cloves, vanilla, cinnamon, nutmeg and other tropical plants grow. Smell and taste seasonal produce while learning about culinary and traditional uses.\n\nThe standard experience includes farm entrance, a local guide, tropical fruit and a traditional spiced-rice lunch. Hotel transport, additional drinks, spice purchases and tips are not included.",
                'pickup_details' => 'Meet at the confirmed spice-farm entrance. Optional hotel transport can be arranged after your pickup area is known.',
                'meta_title' => 'Zanzibar Spice Farm Tour with Local Lunch | Coast Rider',
                'meta_description' => 'Visit a Zanzibar spice farm with a local guide, entrance, spice tasting, tropical fruit and traditional spiced-rice lunch included.',
            ],
            'highlights' => ['Walk through a working spice plantation', 'See, smell and taste more than ten seasonal spices', 'Enjoy traditional spiced rice and tropical fruit', 'Learn from an experienced local spice guide', 'Shop for farm spices optionally after the visit'],
            'included' => ['Professional local spice guide', 'Spice-farm entrance', 'Traditional spiced-rice lunch', 'Seasonal tropical fruit'],
            'excluded' => ['Hotel pickup and return transfer', 'Additional and alcoholic drinks', 'Spice purchases, personal expenses and tips'],
            'itinerary' => [['Farm arrival', 'Meet the local guide at the confirmed spice-farm entrance.'], ['Guided plantation walk', 'Discover seasonal spices, tropical plants and traditional uses.'], ['Tasting', 'Sample available spices and tropical fruit.'], ['Local lunch', 'Enjoy a traditional spiced-rice meal before concluding the experience.']],
        ], [
            ['Where do we meet?', 'Meet your guide at the confirmed spice-farm entrance. Hotel transport can be arranged separately.'],
            ['Is lunch included?', 'Yes. The package includes traditional spiced rice and seasonal tropical fruit. Share any dietary needs in advance.'],
            ['Will the same spices be available every day?', 'The plants and fruits available for tasting vary with the season.'],
            ['Do we have to buy spices?', 'Purchases are optional.'],
        ]);
    }
}
