<?php

namespace Database\Seeders;

class CoastRiderNungwiSunsetPricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('nungwi-turtles-sunset', [
            'max_guests' => 12,
            'rates' => [270, 195, 160, 135, 68],
            'details' => [
                'title' => 'Nungwi Turtle Aquarium & Sunset Dhow',
                'excerpt' => 'Visit a Nungwi turtle aquarium, learn about marine conservation and finish with a private traditional dhow cruise near sunset.',
                'description' => "Travel to Nungwi for a guided turtle-aquarium visit under the venue’s current visitor and animal-welfare rules. Later, board a traditional dhow for coastal views as daylight fades.\n\nThe standard package includes return hotel transfer, aquarium entrance, dhow cruise and guide. Lunch, drinks, tips and personal expenses are not included. Turtle interaction and sunset visibility depend on venue rules and natural conditions.",
                'pickup_details' => 'Return hotel transfer to Nungwi is included from covered areas. Share your exact hotel for the confirmed pickup time and any remote-area adjustment.',
                'meta_title' => 'Nungwi Turtle Aquarium & Sunset Dhow Tour | Coast Rider',
                'meta_description' => 'Visit Nungwi with hotel transfer, turtle-aquarium entrance, guide and a traditional sunset dhow cruise included.',
            ],
            'highlights' => ['Visit a Nungwi turtle conservation aquarium', 'Learn about rescued sea turtles and marine conservation', 'Follow current rules for any permitted turtle interaction', 'Sail on a traditional dhow near sunset', 'Enjoy Indian Ocean coastal views'],
            'included' => ['Return hotel transfer to and from Nungwi', 'Entrance to the confirmed turtle aquarium', 'Traditional dhow cruise', 'Professional local guide'],
            'excluded' => ['Lunch and drinks', 'Guaranteed swimming, touching or feeding of turtles', 'Guaranteed sunset visibility', 'Personal expenses and tips'],
            'itinerary' => [['Hotel pickup', 'Travel to Nungwi from the confirmed hotel.'], ['Aquarium visit', 'Meet the local host and follow current animal-welfare and visitor rules.'], ['North-coast time', 'Enjoy agreed free time before the evening sailing.'], ['Dhow cruise', 'Board the traditional dhow when weather and sea conditions permit.'], ['Hotel return', 'Meet your driver after returning to shore.']],
        ], [
            ['Is hotel transfer included?', 'Return transfer is included from covered areas. Share your hotel name to confirm timing and any remote-area supplement.'],
            ['Is the aquarium entrance included?', 'Yes. Entrance to the confirmed turtle aquarium is included.'],
            ['Can guests swim with the turtles?', 'Any interaction depends on the venue’s current animal-welfare and visitor rules.'],
            ['Is lunch included?', 'Lunch and drinks are separate from the standard package.'],
            ['What if the dhow cannot sail?', 'The crew may adjust or postpone the cruise when sea conditions are unsafe.'],
        ]);
    }
}
