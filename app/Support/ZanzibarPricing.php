<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Tour;
use Illuminate\Validation\ValidationException;

class ZanzibarPricing
{
    public const INCLUDED_SERVICES = ['Hotel pickup and return transfer', 'Activities listed in the itinerary', 'Entrance fees for the listed attractions'];

    public const SOUTH_COAST = 'South & South East Coast';

    public const ZONES = [self::SOUTH_COAST, 'Stone Town', 'North Coast', 'North East Coast', 'West Coast', 'Other location'];

    public const AREAS = ['Stone Town', 'Nungwi', 'Kendwa', 'Matemwe', 'Kiwengwa', 'Pwani Mchangani', 'Paje', 'Jambiani', 'Michamvi', 'Other location'];

    public const MODELS = ['fixed', 'tiered', 'vehicle', 'group', 'quote'];

    public const PENDING = 'To be confirmed in your quotation.';

    public static function includesTransport(Tour $tour): bool
    {
        return array_key_exists('pickup_zones', $tour->zanzibar_pricing ?? []);
    }

    public static function starting(array $policy): array
    {
        $shared = $policy['shared'] ?? [];
        $model = $shared['model'] ?? 'quote';
        $min = max(1, $policy['min_guests'] ?? 1);
        $rates = array_slice($shared['tiers'] ?? [], $min - 1 >= 3 ? 3 : $min - 1, max(0, min(4, $policy['max_guests'] ?? 4) - min($min, 4) + 1), true);
        $rates = array_filter($rates, fn ($rate) => $rate !== null);
        $price = match ($model) {
            'tiered' => $rates ? min($rates) : null,
            'fixed', 'vehicle', 'group' => $shared['rate'] ?? null,
            default => null,
        };
        $tier = $model === 'tiered' && $price !== null ? (int) array_search($price, $rates, true) + 1 : null;

        return [
            'price' => $price,
            'unit' => match ($model) {
                'vehicle' => 'quad', 'group' => 'group', default => 'person'
            },
            'adult_minimum' => $tier === 4 ? max(4, $min) : $tier,
        ];
    }

    public static function publicPolicy(Tour $tour): ?array
    {
        if (! $tour->usesZanzibarQuotation()) {
            return null;
        }
        $policy = $tour->zanzibar_pricing ?? [
            'shared' => $tour->pricing_unit === 'quad' ? ['model' => 'vehicle', 'rate' => $tour->price] : ['model' => 'quote'],
        ];

        return [
            'shared' => $policy['shared'] ?? ['model' => 'quote'],
            'private' => $policy['private'] ?? ['model' => 'quote'],
            'adult_age' => $policy['adult_age'] ?? 12,
            'child_age' => $policy['child_age'] ?? 3,
            'collect_adult_ages' => ! self::includesTransport($tour) && self::collectAdultAges($policy),
            'max_guests' => $policy['max_guests'] ?? null,
            'areas' => array_key_exists('pickup_zones', $policy) ? self::ZONES : self::AREAS,
            'pickup_zones' => array_key_exists('pickup_zones', $policy) ? ($policy['pickup_zones'] ?? []) : null,
            'age_policy_verified' => $policy['age_policy_verified'] ?? null,
            'extras' => array_column($policy['extras'] ?? [], 'name'),
        ];
    }

    public static function collectAdultAges(array $policy): bool
    {
        return collect(['guardian_age', 'driver_age', 'passenger_age', 'min_age'])
            ->contains(fn ($field) => ($policy[$field] ?? 0) > 18);
    }

    public static function supplierApproved(array $policy): bool
    {
        if (empty($policy['supplier_verified']) || (array_key_exists('pickup_zones', $policy)
            && empty($policy['pickup_zones']))) {
            return false;
        }

        $vehicle = ($policy['shared']['model'] ?? null) === 'vehicle' || ($policy['private']['model'] ?? null) === 'vehicle';

        return ! $vehicle || (! empty($policy['occupancy']) && isset($policy['driver_age'], $policy['passenger_age'])
            && ! empty($policy['driver_requirements']));
    }

    public function verifiedVehicleRequirements(Booking $booking): ?array
    {
        $options = $booking->enquiry_options;
        $snapshot = $options['pricing_snapshot'] ?? null;
        if (empty($options['vehicles']) || $snapshot === null) {
            return null;
        }
        $policy = $booking->tour->zanzibar_pricing;
        if (empty($policy['supplier_verified']) || empty($policy['occupancy'])
            || ! isset($policy['driver_age'], $policy['passenger_age']) || empty($policy['driver_requirements'])) {
            throw ValidationException::withMessages(['quote' => 'Configure supplier-verified quad occupancy, driver and passenger requirements before preparing the quotation.']);
        }
        try {
            $this->estimate($booking->tour, [
                'adults' => $snapshot['adult_travelers'],
                'ages' => $snapshot['ages'],
                'adult_ages' => $snapshot['adult_ages'],
                'experience' => $booking->booking_type,
                'vehicles' => $options['vehicles'],
                'start_date' => $booking->travel_date->toDateString(),
            ]);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(['quote' => collect($error->errors())->flatten()->first()]);
        }

        return array_intersect_key($policy, array_flip(['occupancy', 'driver_age', 'passenger_age', 'driver_requirements']));
    }

    public function estimate(Tour $tour, array $request): array
    {
        $policy = $tour->zanzibar_pricing ?? [];
        $experience = $request['experience'] ?? 'shared';
        $plan = $policy[$experience] ?? ['model' => $experience === 'shared' && $tour->pricing_unit === 'quad' ? 'vehicle' : 'quote', 'rate' => $tour->price];
        $customGroup = $tour->pricing_unit === 'group' && ($policy['shared']['model'] ?? null) === 'group';
        if ($customGroup) {
            $plan = $policy['shared'];
            $experience = 'private';
        }
        $model = $plan['model'];
        $inclusive = self::includesTransport($tour);
        $ages = $inclusive ? [] : array_map('intval', $request['ages'] ?? []);
        $adultAges = $inclusive ? [] : array_map('intval', $request['adult_ages'] ?? []);
        $adults = (int) $request['adults'];
        $party = $adults + ($inclusive ? (int) ($request['children'] ?? 0) : count($ages));
        $allAges = [...$ages, ...($adultAges ?: array_fill(0, $adults, 18))];
        $vehicles = (int) ($request['vehicles'] ?? 0);
        $adultAge = $policy['adult_age'] ?? 12;
        $childAge = $policy['child_age'] ?? 3;
        $adultRateGuests = $inclusive ? $adults : $adults + count(array_filter($ages, fn ($age) => $age >= $adultAge));
        $children = $inclusive ? $party - $adults : count(array_filter($ages, fn ($age) => $age >= $childAge && $age < $adultAge));
        $infants = $inclusive ? 0 : count($ages) - ($adultRateGuests - $adults) - $children;
        $eligibility = [];
        $mustConfirm = [];
        $lines = [];
        $line = function (string $label, int $count, mixed $rate) use (&$lines, &$mustConfirm): void {
            if ($count === 0) {
                return;
            }
            if ($rate === null) {
                $mustConfirm[] = $label;

                return;
            }
            $minor = (int) round((float) $rate * 100);
            $lines[] = ['label' => $label, 'quantity' => $count, 'unit_minor' => $minor, 'subtotal_minor' => $minor * $count];
        };

        $overCapacity = ($policy['max_guests'] ?? null) && $party > $policy['max_guests'];
        if ($overCapacity && ! $customGroup) {
            throw ValidationException::withMessages(['adults' => "This tour accommodates at most {$policy['max_guests']} travelers, including children and infants."]);
        }
        if ($party < ($policy['min_guests'] ?? 1)) {
            throw ValidationException::withMessages(['adults' => "This tour requires at least {$policy['min_guests']} travelers."]);
        }
        if (($policy['min_age'] ?? null) !== null && collect($allAges)->contains(fn ($age) => $age < $policy['min_age'])) {
            throw ValidationException::withMessages(['ages' => "The verified minimum age is {$policy['min_age']}."]);
        }
        $guardianAge = (int) ($policy['guardian_age'] ?? 0);
        if ($ages && $guardianAge) {
            $guardians = count(array_filter($adultAges, fn ($age) => $age >= $guardianAge));
            if ($guardianAge === 18 ? $adults < 1 : $guardians < 1) {
                throw ValidationException::withMessages(['adult_ages' => "A traveler aged {$guardianAge} or older must supervise minors."]);
            }
        }
        if ($infants && ($plan['infant_policy'] ?? 'request') === 'prohibited') {
            throw ValidationException::withMessages(['ages' => 'Infants are ineligible for the selected experience.']);
        }

        $date = $request['start_date'] ?? null;
        $outsideValidity = ($date && (($policy['valid_from'] ?? null) && $date < $policy['valid_from']
            || ($policy['valid_until'] ?? null) && $date > $policy['valid_until']));
        $pickup = $request['hotel_location'] ?? null;
        $zoneRestricted = array_key_exists('pickup_zones', $policy);
        $outsideZone = $zoneRestricted && ! in_array($pickup, $policy['pickup_zones'] ?? [], true);

        if ($outsideZone) {
            $mustConfirm[] = 'Tour rate for your hotel area';
        }
        if ($overCapacity) {
            $mustConfirm[] = "Customized itinerary and price for more than {$policy['max_guests']} travelers";
        }
        if ($outsideValidity) {
            $mustConfirm[] = 'Rates for the selected date';
        } elseif ($outsideZone || $overCapacity) {
            // No base price is available for this zone or party size.
        } elseif ($model === 'vehicle') {
            $line('Quads', $vehicles, $plan['rate'] ?? null);
        } elseif ($model === 'group') {
            $line('Group', 1, $plan['rate'] ?? null);
            if ($infants && ($plan['infant_policy'] ?? 'request') === 'request') {
                $mustConfirm[] = 'Infant arrangements';
            }
        } elseif ($model === 'quote') {
            $mustConfirm[] = $experience === 'private' ? 'Private experience' : 'Tour price';
        } else {
            $adultRate = $model === 'tiered'
                ? ($plan['tiers'][min($adultRateGuests, 4) - 1] ?? null)
                : ($plan['rate'] ?? null);
            $line('Adult-rate travelers', $adultRateGuests, $adultRate);
            $line('Children', $children, $plan['child'] ?? null);
            $infantRate = match ($plan['infant_policy'] ?? 'request') {
                'free' => 0,
                'fixed' => $plan['infant'] ?? null,
                default => null,
            };
            $line('Infants', $infants, $infantRate);
        }

        if ($tour->pricing_unit === 'quad' || $model === 'vehicle') {
            $occupancy = $policy['occupancy'] ?? null;
            $passengerAge = $policy['passenger_age'] ?? null;
            $driverAge = $policy['driver_age'] ?? null;
            if ($vehicles > $party || ($occupancy && $party > $vehicles * $occupancy)) {
                throw ValidationException::withMessages(['vehicles' => 'The requested quads cannot accommodate this group.']);
            }
            if ($passengerAge !== null && collect($allAges)->contains(fn ($age) => $age < $passengerAge)) {
                throw ValidationException::withMessages(['ages' => "The verified quad passenger minimum age is {$passengerAge}."]);
            }
            if ($driverAge !== null && ($driverAge <= 18 ? $adults : count(array_filter($adultAges, fn ($age) => $age >= $driverAge))) < $vehicles) {
                throw ValidationException::withMessages(['vehicles' => 'One eligible adult driver is required for every quad.']);
            }
            if (! $occupancy || $passengerAge === null || $driverAge === null || empty($policy['driver_requirements'])) {
                $eligibility[] = 'Quad occupancy, passenger and driver requirements';
            }
        }

        $transfer = $inclusive ? 'none' : ($request['transfer'] ?? 'none');
        $dropoff = $request['dropoff_location'] ?? $pickup;
        foreach (['pickup' => $pickup, 'dropoff' => $dropoff] as $direction => $area) {
            if ($transfer !== $direction && $transfer !== 'round_trip') {
                continue;
            }
            $charge = collect($policy['transfers'] ?? [])->firstWhere('area', $area);
            $seats = $charge['seats'] ?? null;
            $line('Hotel '.$direction, $seats ? (int) ceil($party / $seats) : 1, $seats && ! $outsideValidity && ! $outsideZone && ! $overCapacity ? ($charge['rate'] ?? null) : null);
        }
        foreach (array_unique($inclusive ? [] : ($request['extras'] ?? [])) as $selected) {
            $extra = collect($policy['extras'] ?? [])->firstWhere('name', $selected);
            $line($extra['name'] ?? 'Additional activity', 1, $outsideValidity || $outsideZone || $overCapacity ? null : ($extra['rate'] ?? null));
        }

        return [
            'tour' => $tour->title, 'currency' => $tour->currency, 'experience' => $experience,
            'travel_date' => $date, 'pickup_zone' => $pickup, 'adults' => $adultRateGuests, 'children' => $children, 'infants' => $infants,
            'travelers' => $party, 'adult_travelers' => $adults, 'ages' => $inclusive ? [] : $ages, 'adult_ages' => $inclusive ? [] : $adultAges, 'vehicles' => $vehicles,
            'lines' => $lines, 'subtotal_minor' => $lines ? array_sum(array_column($lines, 'subtotal_minor')) : null,
            'outstanding' => array_values(array_unique([...$mustConfirm, ...$eligibility])),
            'eligibility_pending' => $eligibility, 'estimated_at' => now()->toIso8601String(),
        ];
    }
}
