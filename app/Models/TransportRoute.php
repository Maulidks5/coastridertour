<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class TransportRoute extends Model
{
    public const STANDARD_CAPACITY = 6;
    public const GROUP_QUOTE_MESSAGE = 'Groups of 7 or more passengers require a customized quotation.';
    public const AIRPORT = 'Zanzibar International Airport (ZNZ)';
    public const TYPES = ['arrival', 'departure', 'hotel', 'ferry', 'custom', 'group', 'layover'];
    public const VEHICLES = ['private-vehicle', 'sedan', 'suv-minivan', 'van', 'minibus', 'coach'];

    protected $fillable = [
        'pickup_location', 'destination', 'currency', 'route_type', 'route_key', 'catalogue_key',
        'pickup_aliases', 'destination_aliases', 'route_price', 'round_trip_passenger_price', 'passenger_capacity', 'luggage_capacity', 'vehicle_category', 'child_seat_capacity',
        'is_verified', 'is_featured', 'image_path', 'description', 'itinerary', 'night_surcharge',
        'night_start', 'night_end', 'child_seat_fee', 'is_bidirectional', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'pickup_aliases' => 'array', 'destination_aliases' => 'array',
            'route_price' => 'decimal:2', 'round_trip_passenger_price' => 'decimal:2', 'night_surcharge' => 'decimal:2', 'child_seat_fee' => 'decimal:2',
            'passenger_capacity' => 'integer', 'luggage_capacity' => 'integer', 'child_seat_capacity' => 'integer',
            'is_verified' => 'boolean', 'is_featured' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer',
        ];
    }

    public function scopePubliclyPriced(Builder $query, bool $roundTrip = false): Builder
    {
        return $query->whereNotNull('route_type')->where('currency', 'USD')
            ->where('is_active', true)->where('is_verified', true)->whereNotNull($roundTrip ? 'round_trip_passenger_price' : 'route_price');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(TransportRequest::class);
    }

    public static function locationKey(string $value): string
    {
        $key = Str::of($value)->squish()->lower()->toString();

        return in_array($key, ['airport', 'znz', 'zanzibar international airport'], true)
            ? Str::lower(self::AIRPORT) : $key;
    }

    public static function searchKey(string $value): string
    {
        return preg_replace('/[^a-z0-9]+/', '', Str::lower(Str::ascii($value)));
    }

    public static function pricingKey(string $type, string $pickup, string $destination, int $capacity): string
    {
        return hash('sha256', json_encode([$type, self::locationKey($pickup), self::locationKey($destination), $capacity], JSON_THROW_ON_ERROR));
    }
}
