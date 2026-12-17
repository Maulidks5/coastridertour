<?php

namespace Database\Seeders;

use App\Support\ZanzibarPricing;

class CoastRiderZanzibarExcursionsSeeder extends CoastRiderZanzibarPackagesSeeder
{
    protected const CATALOGUE = 'coast-rider-zanzibar-excursions.json';

    public const CATEGORIES = [
        'culture-heritage' => 'Culture & Heritage',
        'nature-wildlife' => 'Nature & Wildlife',
        'marine-experiences' => 'Marine Experiences',
        'combination-tours' => 'Combination Tours',
        'food-local-experiences' => 'Food & Local Experiences',
        'private-tailor-made-tours' => 'Private Tailor-made Tours',
    ];

    protected function packages(): array
    {
        return array_map(function (array $package): array {
            $package['highlights'] = $package['itinerary'];
            $package['description'] = $package['overview']."\n\n".$package['information'];
            $package['included'] = ZanzibarPricing::INCLUDED_SERVICES;
            $package['excluded'] = ['Travel insurance', 'Personal expenses', 'Optional gratuities'];
            $package['meeting'] = 'Confirm the meeting point with your quotation.';
            $package['information'] .= ' Confirm pickup time and any listed meal in your quotation.';
            if ($package['illustrative']) {
                $package['information'] .= ' Gallery images show Zanzibar scenery and may depict other locations.';
            }

            return $package;
        }, parent::packages());
    }

    protected function pricing(array $package): array
    {
        $group = $package['adult_rates'] === null;
        $plan = $group
            ? ['model' => 'group', 'rate' => $package['price']]
            : ['model' => 'tiered', 'tiers' => $package['adult_rates'], 'child' => $package['child_rate']];

        return [$group ? 'group' : 'person', [
            'adult_age' => 12, 'child_age' => 3, 'supplier_verified' => false, 'age_policy_verified' => false,
            'pickup_zones' => [ZanzibarPricing::SOUTH_COAST],
            'max_guests' => $group ? 6 : null,
            'shared' => $plan + ['infant_policy' => 'request'],
            'private' => ['model' => 'quote', 'infant_policy' => 'request'],
        ]];
    }
}
