<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Models\TransportRoute;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CoastRiderTransferRoutesSeeder extends Seeder
{
    public const RATES = [
        'Stone Town' => 20, 'Chukwani' => 15, 'Mtoni' => 25, 'Kibweni' => 25, 'Bububu' => 30,
        'H/Matt / Mangrove' => 40, 'Mangapwani' => 50, 'Sea Cliff' => 50, 'Kiwengwa' => 60,
        'Pwani Mchangani' => 65, 'Matemwe' => 70, 'Mkokotoni' => 60, 'Nungwi' => 75, 'Kendwa' => 75,
        'Pongwe' => 60, 'Chwaka' => 50, 'Uroa' => 50, 'Tunguu' => 40, 'Unguja Ukuu' => 50,
        'Jozani' => 50, 'Paje' => 60, 'Bwejuu' => 65, 'Dongwe' => 75, 'Michamvi' => 80,
        'Pingwe' => 80, 'Jambiani' => 75, 'Makunduchi' => 80, 'Kizimkazi' => 75, 'Fumba' => 45,
    ];

    public const ALIASES = [
        'Stone Town' => ['Stonetown', 'Stone Town Zanzibar'],
        'Chukwani' => ['Chukuwani'],
        'H/Matt / Mangrove' => ['H/Matt', 'H Matt', 'Mangrove'],
        'Sea Cliff' => ['Seacliff', 'Sea Cliff Resort'],
        'Pwani Mchangani' => ['Pwani-Mchangani', 'Pwani Mchangani Beach'],
        'Matemwe' => ['Matemwe Beach'],
        'Nungwi' => ['Nungwi Beach'],
        'Kendwa' => ['Kendwa Beach'],
        'Unguja Ukuu' => ['Unguja-Ukuu'],
        'Jozani' => ['Jozani Forest'],
        'Paje' => ['Paje Beach'],
        'Jambiani' => ['Jambiani Beach'],
    ];

    private const FEATURED = [
        'Stone Town' => '/images/experiences/home-collage/stone-town.webp',
        'Nungwi' => '/images/tours/nungwi-turtles-sunset/gallery/nungwi-beach.webp',
        'Kendwa' => '/images/experiences/kendwa-beach.webp',
        'Paje' => '/images/tours/zanzibar-catalogue/paje-640.webp',
        'Matemwe' => '/images/transfers/matemwe.webp',
        'Jambiani' => '/images/transfers/jambiani.webp',
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            TransportRoute::query()->whereNull('route_type')->where('is_active', true)->update(['is_active' => false]);

            foreach (self::RATES as $destination => $price) {
                $this->add('airport-'.Str::slug($destination), 'arrival', $destination, $price, [
                    'is_verified' => ! in_array($destination, ['Chukwani', 'H/Matt / Mangrove'], true),
                    'destination_aliases' => self::ALIASES[$destination] ?? [],
                    'is_featured' => isset(self::FEATURED[$destination]),
                    'image_path' => self::FEATURED[$destination] ?? null,
                    'sort_order' => isset(self::FEATURED[$destination])
                        ? array_search($destination, array_keys(self::FEATURED), true) + 1 : 50,
                ]);
            }

            $this->add('city-spice-layover', 'layover', 'Zanzibar City & Spice Layover Experience', 200, [
                'is_verified' => true,
                'description' => 'Share your flight schedule so we can tailor your stops. Entrance fees, meals and additional services are confirmed separately. Allow time for check-in and security.',
                'itinerary' => "Airport pickup\nStone Town city tour\nSpice farm tour\nNearest suitable beach\nReturn to the airport",
                'image_path' => self::FEATURED['Stone Town'],
            ]);

            foreach ([
                'transfer_inclusions' => "Private vehicle\nProfessional driver\nAirport or hotel pickup\nDirect destination drop-off\nLuggage assistance\nFuel and transportation",
                'transfer_exclusions' => "Personal expenses\nOptional gratuities\nAdditional stops\nUnplanned waiting time\nAdditional services",
                'transfer_terms_verified' => '0',
            ] as $key => $value) {
                SiteSetting::query()->firstOrCreate(['key' => $key], [
                    'group' => 'transfers', 'label' => Str::headline($key), 'type' => 'text', 'value' => $value,
                ]);
            }
        });

        SiteSetting::forgetCache();
    }

    private function add(string $key, string $type, string $destination, int $price, array $extras): void
    {
        if (TransportRoute::query()->where('catalogue_key', $key)->exists()) {
            return;
        }

        $route = TransportRoute::query()->firstOrCreate(
            ['route_key' => TransportRoute::pricingKey($type, TransportRoute::AIRPORT, $destination, TransportRoute::STANDARD_CAPACITY)],
            $extras + [
                'route_type' => $type, 'pickup_location' => TransportRoute::AIRPORT, 'destination' => $destination,
                'route_price' => $price, 'currency' => 'USD', 'passenger_capacity' => TransportRoute::STANDARD_CAPACITY,
                'is_active' => true, 'is_bidirectional' => false,
            ],
        );
        $route->update(['catalogue_key' => $key]);
    }
}
