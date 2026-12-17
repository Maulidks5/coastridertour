<?php

namespace App\Support;

use App\Models\SiteSetting;
use App\Models\TransportRoute;
use Illuminate\Support\Collection;

class TransferPricing
{
    public const TYPE_LABELS = [
        'arrival' => 'Airport Arrival', 'departure' => 'Airport Departure', 'round-trip' => 'Round Trip',
        'hotel' => 'Hotel-to-Hotel', 'ferry' => 'Ferry Transfers', 'custom' => 'Custom Transfers',
        'group' => 'Group Transport', 'layover' => 'Zanzibar City & Spice Layover Experience',
    ];

    public function catalogue(bool $roundTrip = false): Collection
    {
        return TransportRoute::query()->publiclyPriced($roundTrip)->where('passenger_capacity', '<=', TransportRoute::STANDARD_CAPACITY)->orderBy('sort_order')->orderBy('id')->get();
    }

    public function card(TransportRoute $route): array
    {
        return [
            'id' => $route->id, 'type' => $route->route_type, 'pickup' => $route->pickup_location,
            'destination' => $route->destination,
            'price' => $route->is_verified && $route->route_price !== null && $route->passenger_capacity <= TransportRoute::STANDARD_CAPACITY
                ? (float) $route->route_price : null,
            'capacity' => $route->passenger_capacity, 'featured' => $route->is_featured,
            'image' => $route->image_path, 'description' => $route->description, 'itinerary' => $route->itinerary,
        ];
    }

    public function airportRoutes(): Collection
    {
        return TransportRoute::query()->where('is_active', true)->where('currency', 'USD')->where('route_type', 'arrival')
            ->orderBy('sort_order')->orderBy('id')->get()
            ->groupBy(fn (TransportRoute $route) => TransportRoute::locationKey($route->destination))
            ->map(fn (Collection $routes) => $routes->sortBy('passenger_capacity')->first())->values();
    }

    public function airportPlaces(): Collection
    {
        $options = TransportRoute::query()->where('is_active', true)->whereIn('route_type', ['arrival', 'departure'])->get()
            ->map(fn (TransportRoute $route) => $route->route_type === 'arrival'
                ? ['name' => $route->destination, 'aliases' => $route->destination_aliases ?? []]
                : ['name' => $route->pickup_location, 'aliases' => $route->pickup_aliases ?? []]);

        return $options->groupBy(fn ($location) => TransportRoute::locationKey($location['name']))
            ->map(fn (Collection $locations) => [
                'name' => $locations->first()['name'],
                'aliases' => $locations->pluck('aliases')->flatten()->unique()->values(),
            ])->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    private function canonicalName(string $value, Collection $routes): string
    {
        $key = TransportRoute::searchKey($value);
        if ($key === '') {
            return $value;
        }
        $options = $routes->flatMap(fn (TransportRoute $route) => [
            ['name' => $route->pickup_location, 'aliases' => $route->pickup_aliases ?? []],
            ['name' => $route->destination, 'aliases' => $route->destination_aliases ?? []],
        ]);
        $direct = $options->first(fn ($place) => TransportRoute::searchKey($place['name']) === $key);
        if ($direct) {
            return $direct['name'];
        }
        $aliases = $options->filter(fn ($place) => collect($place['aliases'])->contains(fn ($alias) => TransportRoute::searchKey($alias) === $key))
            ->pluck('name')->unique(fn ($name) => TransportRoute::locationKey($name));

        return $aliases->count() === 1 ? $aliases->first() : $value;
    }

    public function terms(): ?array
    {
        $settings = SiteSetting::publicValues();
        if (($settings['transfer_terms_verified'] ?? null) !== '1') {
            return null;
        }

        return ['inclusions' => $settings['transfer_inclusions'] ?? '', 'exclusions' => $settings['transfer_exclusions'] ?? ''];
    }

    private function locations(array $data, Collection $routes): array
    {
        return [
            'pickup_location' => in_array($data['transfer_type'], ['arrival', 'layover'], true)
                ? TransportRoute::AIRPORT : $this->canonicalName($data['pickup_location'], $routes),
            'destination' => $data['transfer_type'] === 'departure' ? TransportRoute::AIRPORT : $this->canonicalName($data['destination'], $routes),
        ];
    }

    public function estimate(array $data): array
    {
        $type = $data['transfer_type'];
        $unit = $type === 'layover' ? 'vehicle' : 'passenger';
        $quantity = $unit === 'passenger' ? (int) $data['passengers'] : 1;
        $allRoutes = TransportRoute::query()->whereNotNull('route_type')->where('is_active', true)->get();
        $locations = $this->locations($data, $allRoutes);
        $group = $data['passengers'] > TransportRoute::STANDARD_CAPACITY;
        if ($group || ! empty($data['custom_location'])) {
            return $locations + [
                'version' => 1, 'type' => $type, 'pricing_unit' => $unit, 'currency' => 'USD', 'lines' => [], 'pricing_mode' => 'CUSTOM_QUOTE',
                'subtotal_minor' => null, 'outstanding' => [$group ? TransportRoute::GROUP_QUOTE_MESSAGE : 'Custom pickup or destination'],
                'terms' => $this->terms(),
            ];
        }
        $pickup = $locations['pickup_location'];
        $destination = $locations['destination'];
        $airport = TransportRoute::locationKey(TransportRoute::AIRPORT);
        $outboundTypes = [$type];
        $returnTypes = [];
        if ($type === 'round-trip') {
            if (TransportRoute::locationKey($pickup) === $airport) {
                [$outboundTypes, $returnTypes] = [['arrival'], ['departure']];
            } elseif (TransportRoute::locationKey($destination) === $airport) {
                [$outboundTypes, $returnTypes] = [['departure'], ['arrival']];
            } else {
                $outboundTypes = $returnTypes = ['hotel', 'ferry', 'custom', 'group'];
            }
        }

        $legs = [[$outboundTypes, $pickup, $destination, $data['pickup_time'] ?? null]];
        if ($type === 'round-trip') {
            $legs[] = [$returnTypes, $destination, $pickup, $data['return_time'] ?? null];
        }

        $routes = $this->catalogue($type === 'round-trip')->sortBy('passenger_capacity');
        $outstanding = [];
        $lines = [];
        $subtotal = 0;
        $fullyRouted = true;
        foreach ($legs as [$services, $from, $to, $time]) {
            $label = "{$from} → {$to}";
            $route = $routes->first(fn (TransportRoute $route) => in_array($route->route_type, $services, true)
                && TransportRoute::locationKey($route->pickup_location) === TransportRoute::locationKey($from)
                && TransportRoute::locationKey($route->destination) === TransportRoute::locationKey($to)
                && $data['passengers'] <= $route->passenger_capacity
                && ($route->luggage_capacity === null || $data['luggage'] <= $route->luggage_capacity));

            if (! $route) {
                $fullyRouted = false;
                $outstanding[] = "Price and vehicle capacity for {$label}";
                continue;
            }

            $base = $this->minor($type === 'round-trip' ? $route->round_trip_passenger_price : $route->route_price);
            $charges = [];
            if ($data['luggage'] > 0 && $route->luggage_capacity === null) {
                $outstanding[] = 'Luggage capacity';
            }

            if ($data['child_seats'] > $route->child_seat_capacity) {
                $outstanding[] = 'Child-seat availability and any fee';
            } elseif ($data['child_seats'] > 0) {
                $charges['child_seats_minor'] = $this->minor($route->child_seat_fee) * $data['child_seats'];
            }

            if ($route->night_surcharge > 0) {
                if (! $time) {
                    $outstanding[] = 'Pickup time for the applicable night fee';
                } elseif ($this->isNight($time, $route)) {
                    $charges['night_minor'] = $this->minor($route->night_surcharge);
                }
            }

            $extra = array_sum($charges);
            $total = $base * $quantity + $extra;
            $subtotal += $total;
            $lines[] = [
                'route_id' => $route->id, 'route' => $label, 'type' => $route->route_type, 'capacity' => $route->passenger_capacity,
                'vehicle_category' => $route->vehicle_category, 'base_minor' => $base, 'quantity' => $quantity, 'charges' => $charges, 'total_minor' => $total,
            ];
        }

        if ($type === 'layover') {
            $outstanding[] = 'Entrance fees, meals and itinerary changes';
        }
        if (! empty($data['notes']) || ! empty($data['has_special_requests'])) {
            $outstanding[] = 'Special requests and any additional charges';
        }

        return $locations + [
            'version' => 1, 'type' => $type, 'pricing_unit' => $unit, 'currency' => 'USD', 'lines' => $lines,
            'pricing_mode' => ! $fullyRouted ? 'CUSTOM_QUOTE' : ($outstanding ? 'ESTIMATED_SUBTOTAL' : 'STANDARD'),
            'subtotal_minor' => $fullyRouted ? $subtotal : null, 'outstanding' => array_values(array_unique($outstanding)),
            'terms' => $this->terms(),
        ];
    }

    private function minor(string $price): int
    {
        return (int) round((float) $price * 100);
    }

    private function isNight(string $time, TransportRoute $route): bool
    {
        $start = substr($route->night_start, 0, 5);
        $end = substr($route->night_end, 0, 5);

        return $start > $end ? ($time >= $start || $time < $end) : ($time >= $start && $time < $end);
    }
}
