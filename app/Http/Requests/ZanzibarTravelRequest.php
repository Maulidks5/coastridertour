<?php

namespace App\Http\Requests;

use App\Models\Tour;
use App\Support\ZanzibarPricing;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ZanzibarTravelRequest
{
    public static function rules(Request $request, Tour $tour, bool $final = false): array
    {
        $vehicles = $tour->pricing_unit === 'quad'
            || ($tour->zanzibar_pricing[$request->input('experience', 'shared')]['model'] ?? null) === 'vehicle';
        $youngGuests = max(0, min(20, $request->integer('children'))) + max(0, min(20, $request->integer('infants')));
        $requireAdultAges = ! ZanzibarPricing::includesTransport($tour) && ZanzibarPricing::collectAdultAges($tour->zanzibar_pricing ?? []);

        $zoneRestricted = ZanzibarPricing::includesTransport($tour);
        $areas = $zoneRestricted ? ZanzibarPricing::ZONES : ZanzibarPricing::AREAS;
        $hotelRule = $final ? ($zoneRestricted ? 'required' : 'required_unless:transfer,none') : 'nullable';

        return [
            'start_date' => [$final ? 'required' : 'nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'adults' => ['required', 'integer', 'min:1', 'max:30'],
            'children' => ['required', 'integer', 'min:0', 'max:20'],
            'infants' => [Rule::excludeIf($zoneRestricted), 'sometimes', 'integer', 'min:0', 'max:20'],
            'ages' => [Rule::excludeIf($zoneRestricted), Rule::requiredIf($youngGuests > 0), 'array', 'list', 'size:'.$youngGuests],
            'ages.*' => ['required', 'integer', 'between:0,17'],
            'adult_ages' => [Rule::excludeIf(! $requireAdultAges), 'required', 'array', 'list', 'size:'.$request->integer('adults')],
            'adult_ages.*' => ['required', 'integer', 'between:18,120'],
            'experience' => ['required', Rule::in(['shared', 'private'])],
            'transfer' => [Rule::excludeIf($zoneRestricted), 'required', Rule::in(['none', 'pickup', 'dropoff', 'round_trip'])],
            'hotel' => [$hotelRule, 'nullable', 'string', 'max:150'],
            'hotel_location' => [$hotelRule, 'nullable', Rule::in($areas)],
            'dropoff_location' => [Rule::excludeIf($zoneRestricted), 'nullable', Rule::in($areas)],
            'dropoff_details' => [Rule::excludeIf($zoneRestricted), 'nullable', 'string', 'max:150'],
            'dietary' => ['nullable', 'string', 'max:500'],
            'activity_request' => ['nullable', 'string', 'max:500'],
            'extras' => [Rule::excludeIf($zoneRestricted), 'sometimes', 'array', 'list', 'max:15'],
            'extras.*' => ['required', 'string', 'max:100', 'distinct'],
            'vehicles' => [$vehicles ? 'required' : 'prohibited', 'nullable', 'integer', 'min:1', 'max:50'],
            'participants' => [$vehicles && $final ? 'required' : 'nullable', 'nullable', 'integer', 'min:1', 'max:70'],
            'subtotal_minor' => ['prohibited'],
            'estimated_price' => ['prohibited'],
            'total' => ['prohibited'],
        ];
    }
}
