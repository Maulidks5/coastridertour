<?php

namespace Database\Seeders;

class CoastRiderSunsetDinnerPricingSeeder extends CoastRiderTourPricingSeeder
{
    public function run(): void
    {
        $this->applyPricing('private-sunset-dinner-cruise', [
            'max_guests' => 8,
            'rates' => [525, 263, 175, 135, 50],
            'details' => [
                'title' => 'Private Zanzibar Sunset Dinner Cruise',
                'excerpt' => 'Celebrate a special evening aboard a private vessel with coastal sunset views, attentive local service and a confirmed dinner menu.',
                'description' => "Begin with private hotel transfer to the confirmed departure point and board a vessel reserved exclusively for your group. Relax with Zanzibar coastal views and refreshments while the crew follows the safest route for the evening.\n\nEnjoy dinner according to the menu confirmed before payment, with dietary requirements arranged in advance. Vessel type, departure point and route depend on availability and sea conditions; sunset colours and visibility cannot be guaranteed.",
                'duration' => 'Half Day (Evening)',
                'location' => 'Zanzibar Coast',
                'pickup_details' => 'Private return pickup is included from covered South and South-East Coast hotels. Share your exact hotel when booking so we can confirm the departure point, evening pickup time and any remote-area supplement before payment.',
                'meta_title' => 'Private Zanzibar Sunset Dinner Cruise | Coast Rider Tour',
                'meta_description' => 'Book a premium private Zanzibar sunset dinner cruise with hotel transport, exclusive vessel, local crew, confirmed dinner and refreshments.',
            ],
            'included' => [
                'Private return hotel transfer from covered pickup areas',
                'Private vessel reserved exclusively for your group',
                'Experienced local captain, crew and onboard service',
                'Dinner according to the menu confirmed before payment',
                'Seasonal fruit, drinking water and confirmed soft drinks',
                'Life jackets and standard onboard safety equipment',
                'Applicable activity fees, taxes and service charges',
            ],
            'excluded' => [
                'Alcoholic drinks unless listed in the confirmation',
                'Premium seafood, celebration cake, decorations or photography unless added',
                'Guaranteed sunset visibility or a fixed sailing route',
                'Tips, personal purchases and unconfirmed pickup supplements',
            ],
        ], [
            ['Is hotel pickup included?', 'Private return pickup is included from covered South and South-East Coast hotels. Share your hotel for confirmation.'],
            ['Will other groups join the cruise?', 'The vessel is reserved for your group.'],
            ['What dinner is included?', 'We confirm the menu and non-alcoholic refreshments in advance. Share any dietary needs before booking.'],
            ['What if sea conditions are unsafe?', 'The operator may adjust or reschedule the cruise based on weather and sea conditions.'],
        ]);
    }
}
