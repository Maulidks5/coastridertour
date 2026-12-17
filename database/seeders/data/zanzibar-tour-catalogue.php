<?php

// Public USD starting prices observed on 2026-12-13. Each group's source takes
// precedence over duplicate cards on other reference pages.
return [
    // https://zanzibarworld.com/tours/
    'excursions' => [
        ['safari-blue', 'Safari Blue Dhow Trip', 'Full Day', 'Menai Bay', 49],
        ['spice-prison-stone-town', 'Spice Farm, Changuu Island and Stone Town', 'Full Day', 'Central Zanzibar', 48],
        ['jozani-spice-stone-town', 'Jozani Forest, Spice Farm and Stone Town', 'Full Day', 'Central Zanzibar', 50],
        ['jozani-spice-prison-island', 'Jozani Forest, Spice Farm and Changuu Island', 'Full Day', 'Zanzibar', 52],
        ['prison-island-nakupenda', 'Changuu Island and Nakupenda Sandbank', 'Full Day', 'Stone Town Coast', 59],
        ['zanzibar-market-cooking-class', 'Zanzibar Market Visit and Swahili Cooking', 'Full Day', 'Zanzibar', 35],
        ['zanzibar-kayaking', 'Kayaking in Zanzibar', 'Duration to confirm', 'Zanzibar', 40],
        ['prison-island-bawe-snorkeling', 'Changuu Visit and Bawe Reef Snorkeling', 'Duration to confirm', 'Stone Town Coast', 38],
        ['bawe-island-snorkeling', 'Snorkeling at Bawe Island', 'Duration to confirm', 'Bawe Island', 35],
        ['zanzibar-village-nature-walk', 'Zanzibar Village Visit and Nature Walk', 'Full Day', 'Zanzibar', 45],
        ['red-colobus-mangrove-tour', 'Red Colobus and Mangrove Walk', 'Duration to confirm', 'Zanzibar', 35],
        ['nungwi-turtles-sunset', 'Nungwi Turtle Visit and Private Dhow at Sunset', 'Duration to confirm', 'Nungwi', 55],
        ['stone-town-tour', 'Guided Stone Town Heritage Walk', 'Half Day', 'Stone Town', 25],
        ['prison-island', 'Guided Changuu Island Visit', 'Half Day', 'Changuu Island', 35],
        ['spice-tour', 'Zanzibar Spice Farm Visit', 'Half Day', 'Zanzibar', 15],
        ['nakupenda-half-day', 'Nakupenda Sandbank Half-Day Trip', 'Half Day', 'Nakupenda Sandbank', 45],
        ['jozani-forest', 'Guided Walk in Jozani Forest', 'Half Day', 'Jozani', 20],
        ['sunset-dhow-cruise', 'Sunset Cruise on a Zanzibar Dhow', 'Half Day', 'Zanzibar', 25],
        ['kizimkazi-dolphin-trip', 'Dolphin-Watching Boat Trip in Kizimkazi', 'Half Day', 'Kizimkazi', 25],
        ['mnemba-island', 'Reef Snorkeling off Mnemba', 'Half Day', 'Mnemba Atoll', 38],
        ['mnemba-dolphin-snorkeling', 'Mnemba Snorkeling and Dolphin Watching', 'Half Day', 'Mnemba Atoll', 46],
        ['mnemba-nungwi-kendwa', 'Mnemba Reef, Nungwi and Kendwa', 'Full Day', 'North Zanzibar', 45],
        ['zanzibar-village-atv', 'Zanzibar Village Quad Bike Tour', 'Half Day', 'Zanzibar', 120],
        ['zanzibar-horse-riding', 'Horseback Riding in Zanzibar', 'Half Day', 'Zanzibar', 65],
        ['zanzibar-parasailing', 'Parasailing off Zanzibar', 'Duration to confirm', 'Zanzibar', 75],
        ['nungwi-kendwa-beaches', 'Beach Day in Nungwi and Kendwa', 'Full Day', 'North Zanzibar', 295],
        ['jozani-kayaking', 'Jozani Forest and a Kayaking Trip', 'Duration to confirm', 'Jozani', 65],
        ['blue-lagoon-snorkeling', 'Snorkeling at Blue Lagoon', 'Half Day', 'Blue Lagoon', 30],
        ['jozani-butterflies', 'Butterfly Visit and Jozani Forest Walk', 'Half Day', 'Jozani', 25],
        ['snorkeling-rock-restaurant', 'Snorkeling and a Lunch Stop at The Rock', 'Half Day', 'South East Zanzibar', 35],
        ['kendwa-nungwi-jet-ski', 'Jet Skiing off Kendwa and Nungwi', 'Duration to confirm', 'North Zanzibar', 75],
        ['jozani-kuza-blue-lagoon-rock', 'Jozani, Kuza Cave, Blue Lagoon and The Rock', 'Duration to confirm', 'South East Zanzibar', 85],
        ['zanzibar-sea-walk', 'Underwater Sea Walk in Zanzibar', 'Duration to confirm', 'Zanzibar', 75],
        ['dar-city-tour-from-zanzibar', 'Dar es Salaam City Visit by Ferry from Zanzibar', 'Day Trip', 'Dar es Salaam', 195],
        ['zanzibar-day-tour-from-dar', 'Zanzibar Day Visit by Ferry from Dar es Salaam', 'Day Trip', 'Zanzibar', 235],
    ],
    'island-tour-packages' => [
        2 => 75, 3 => 215, 4 => 265, 5 => 315, 6 => 265, 7 => 415, 8 => 565, 9 => 515, 10 => 565,
    ],
    // https://zanzibarworld.com/zanzibar-vacation-tour-packages/
    'zanzibar-holidays' => [
        3 => 398, 4 => 616, 5 => 736, 6 => 1116, 7 => 1298, 8 => 1330, 9 => 1428, 10 => 1589,
    ],
    // https://zanzibarworld.com/safaris-from-zanzibar/
    'zanzibar-safaris' => [
        ['mikumi-day-safari', 'Mikumi Fly-In Game Drive from Zanzibar', '1 Day', 'Mikumi', 475],
        ['nyerere-day-safari', 'Nyerere Fly-In Game Drive from Zanzibar', '1 Day', 'Nyerere', 475],
        ['mikumi-two-day-safari', 'Overnight Fly-In Safari to Mikumi', '2 Days / 1 Night', 'Mikumi', 895],
        ['nyerere-two-day-fly-in', 'Overnight Fly-In Safari to Nyerere', '2 Days / 1 Night', 'Nyerere', 920],
        ['serengeti-two-day-from-zanzibar', 'Overnight Serengeti Safari from Zanzibar', '2 Days / 1 Night', 'Serengeti', 1676],
        ['serengeti-three-day-from-zanzibar', 'Serengeti Safari from Zanzibar', '3 Days / 2 Nights', 'Serengeti', 2048],
        ['serengeti-balloon-from-zanzibar', 'Serengeti Game Drives and Balloon Safari from Zanzibar', '3 Days / 2 Nights', 'Serengeti', 2793],
        ['northern-parks-natron-five-day', 'Tarangire, Manyara, Ngorongoro and Natron from Zanzibar', '5 Days / 4 Nights', 'Northern Tanzania', 2338],
        ['ngorongoro-two-day-from-zanzibar', 'Ngorongoro Crater Safari from Zanzibar', '2 Days / 1 Night', 'Ngorongoro', 1495],
        ['tarangire-ngorongoro-three-day', 'Tarangire and Ngorongoro Safari from Zanzibar', '3 Days / 2 Nights', 'Northern Tanzania', 1811],
        ['ngorongoro-manyara-tarangire-three-day', 'Ngorongoro, Manyara and Tarangire from Zanzibar', '3 Days / 2 Nights', 'Northern Tanzania', 1870],
        ['tarangire-ngorongoro-natron-four-day', 'Tarangire, Ngorongoro and Natron from Zanzibar', '4 Days / 3 Nights', 'Northern Tanzania', 2093],
        ['tarangire-manyara-two-day', 'Overnight Tarangire and Lake Manyara from Zanzibar', '2 Days / 1 Night', 'Northern Tanzania', 1140],
        ['serengeti-ngorongoro-four-day-from-zanzibar', 'Serengeti and Ngorongoro Safari from Zanzibar', '4 Days / 3 Nights', 'Northern Tanzania', 2983],
    ],
    // https://zanzibarworld.com/tanzania-safari/
    'mainland-safaris' => [
        4 => 1550, 5 => 1770, 6 => 2040, 7 => 2480, 8 => 2600, 9 => 2980, 10 => 3720, 11 => 4525, 12 => 3255,
    ],
    'combined-safari' => [
        ['tanzania-safari-zanzibar-seven-day', 'Tanzania Wildlife and Zanzibar Escape', '7 Days / 6 Nights', 'Tanzania and Zanzibar', 1750],
    ],
];
