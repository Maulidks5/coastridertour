<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RentalVehicle;
use App\Models\SiteSetting;
use App\Models\TransportRoute;
use App\Support\TransferPricing;
use App\Support\WebImageStorage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;
use Inertia\Response;

class TransportRouteController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Transport/Routes', [
            'routes' => TransportRoute::query()->whereNotNull('route_type')->orderBy('sort_order')->orderBy('destination')->get(),
            'legacyRoutes' => TransportRoute::query()->whereNull('route_type')->orderBy('id')->get(['id', 'pickup_location', 'destination']),
            'types' => Arr::except(TransferPricing::TYPE_LABELS, ['round-trip']),
            'vehicles' => TransportRoute::VEHICLES,
            'airport' => TransportRoute::AIRPORT,
            'standardCapacity' => TransportRoute::STANDARD_CAPACITY,
            'terms' => SiteSetting::query()->whereIn('key', ['transfer_inclusions', 'transfer_exclusions', 'transfer_terms_verified'])->pluck('value', 'key'),
            'rentalVehicles' => RentalVehicle::query()->orderBy('id')->get()->map(fn (RentalVehicle $vehicle) => $vehicle->card()),
        ]);
    }

    public function updateRental(Request $request, RentalVehicle $rentalVehicle, WebImageStorage $images): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'passengers' => ['required', 'integer', 'between:1,100'],
            'currency' => ['required', 'in:USD,TZS,EUR,GBP'],
            'self_drive_rate' => ['present', 'nullable', 'numeric', 'decimal:0,2', 'between:0.01,999999.99'],
            'with_driver_rate' => ['present', 'nullable', 'numeric', 'decimal:0,2', 'between:0.01,999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288'],
        ]);

        unset($data['image']);
        if ($request->hasFile('image')) {
            $data['image_path'] = '/storage/'.$images->store($request->file('image'), 'rentals');
        }

        $rentalVehicle->update($data);

        return back()->with('success', 'Rental vehicle and daily rates updated.');
    }

    public function store(Request $request, WebImageStorage $images): RedirectResponse
    {
        return $this->saveRoute($request, new TransportRoute(), $images);
    }

    public function update(Request $request, TransportRoute $transportRoute, WebImageStorage $images): RedirectResponse
    {
        abort_unless($transportRoute->route_type !== null, 404);

        return $this->saveRoute($request, $transportRoute, $images);
    }

    public function destroy(TransportRoute $transportRoute): RedirectResponse
    {
        $transportRoute->update(['is_active' => false]);

        return back()->with('success', 'Transfer rate archived.');
    }

    public function updateTerms(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'transfer_inclusions' => ['nullable', Rule::requiredIf($request->boolean('transfer_terms_verified')), 'string', 'max:2400'],
            'transfer_exclusions' => ['nullable', Rule::requiredIf($request->boolean('transfer_terms_verified')), 'string', 'max:2400'],
            'transfer_terms_verified' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($data): void {
            foreach ($data as $key => $value) {
                SiteSetting::query()->updateOrCreate(['key' => $key], [
                    'group' => 'transfers', 'label' => Str::headline($key), 'type' => 'text',
                    'value' => is_bool($value) ? (string) (int) $value : $value,
                ]);
            }
        });
        SiteSetting::forgetCache();

        return back()->with('success', 'Transfer service information saved.');
    }

    private function saveRoute(Request $request, TransportRoute $route, WebImageStorage $images): RedirectResponse
    {
        $data = $request->validate([
            'route_type' => ['required', Rule::in(TransportRoute::TYPES)],
            'pickup_location' => ['required', 'string', 'max:190'],
            'destination' => ['required', 'string', 'max:190'],
            'pickup_aliases' => ['sometimes', 'array', 'max:20'],
            'pickup_aliases.*' => ['required', 'string', 'max:120'],
            'destination_aliases' => ['sometimes', 'array', 'max:20'],
            'destination_aliases.*' => ['required', 'string', 'max:120'],
            'route_price' => ['nullable', 'numeric', 'decimal:0,2', 'between:0.01,999999'],
            'round_trip_passenger_price' => ['nullable', 'numeric', 'decimal:0,2', 'between:0.01,999999'],
            'passenger_capacity' => ['required', 'integer', 'between:1,100'],
            'luggage_capacity' => ['nullable', 'integer', 'between:0,100'],
            'vehicle_category' => ['required', Rule::in(TransportRoute::VEHICLES)],
            'child_seat_capacity' => ['required', 'integer', 'between:0,20', 'lte:passenger_capacity'],
            'child_seat_fee' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999'],
            'night_surcharge' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999'],
            'night_start' => ['required', 'date_format:H:i'],
            'night_end' => ['required', 'date_format:H:i'],
            'description' => ['nullable', 'string', 'max:2000'],
            'itinerary' => ['nullable', 'string', 'max:2000'],
            'is_verified' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'is_featured' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'between:0,9999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $type = $data['route_type'];
        if (in_array($type, ['arrival', 'layover'], true)) {
            $data['pickup_location'] = TransportRoute::AIRPORT;
        }
        if ($type === 'departure') {
            $data['destination'] = TransportRoute::AIRPORT;
        }
        $data['pickup_location'] = Str::squish($data['pickup_location']);
        $data['destination'] = Str::squish($data['destination']);
        if (TransportRoute::locationKey($data['pickup_location']) === TransportRoute::locationKey($data['destination'])) {
            throw ValidationException::withMessages(['destination' => 'Choose a different destination.']);
        }
        $prices = $data + $route->only(['route_price', 'round_trip_passenger_price']);
        if ($request->boolean('is_verified') && ! isset($prices['route_price'])
            && ($type === 'layover' || ! isset($prices['round_trip_passenger_price']))) {
            throw ValidationException::withMessages(['route_price' => $type === 'layover'
                ? 'Enter a vehicle price before verifying the rate.'
                : 'Enter a one-way vehicle price or a Round Trip passenger price before verifying the rate.']);
        }
        $data['route_key'] = TransportRoute::pricingKey($type, $data['pickup_location'], $data['destination'], (int) $data['passenger_capacity']);
        unset($data['image']);
        $path = $request->hasFile('image') ? $images->store($request->file('image'), 'transfers', 1200) : null;
        try {
            $route->fill($data + ['currency' => 'USD', 'is_bidirectional' => false] + ($path ? ['image_path' => '/storage/'.$path] : []))->save();
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            if ($error instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['destination' => 'This direction and vehicle capacity already have a rate. Edit the existing route.']);
            }
            throw $error;
        }

        return back()->with('success', 'Transfer rate saved.');
    }
}
