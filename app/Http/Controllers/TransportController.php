<?php

namespace App\Http\Controllers;

use App\Mail\NewWebsiteSubmission;
use App\Models\Tour;
use App\Models\TransportRequest;
use App\Models\TransportRoute;
use App\Support\SendsSubmissionEmail;
use App\Support\TransferPricing;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TransportController extends Controller
{
    use SendsSubmissionEmail;

    public function index(Request $request, TransferPricing $pricing): Response
    {
        $routes = $pricing->airportRoutes()->concat($pricing->catalogue()->where('route_type', '!=', 'arrival'));
        $cards = $routes->map(fn (TransportRoute $route) => $pricing->card($route));
        $selection = $routes->firstWhere('id', $request->integer('route'));

        $tourSlug = $request->string('tour')->toString();
        $sourceTour = preg_match('/^[a-z0-9-]{1,180}$/D', $tourSlug)
            ? Tour::published()->whereIn('experience_type', ['zanzibar_tour', 'water_sport'])
                ->where('slug', $tourSlug)->first(['slug', 'title'])
            : null;

        return Inertia::render('Transport', [
            'sourceTour' => $sourceTour,
            'initialPassengers' => $sourceTour ? min(100, max(1, $request->integer('passengers', 1))) : 1,
            'submittedRequest' => session('transport_request'),
            'routes' => $cards->values(),
            'types' => TransferPricing::TYPE_LABELS,
            'airport' => TransportRoute::AIRPORT,
            'airportPlaces' => $pricing->airportPlaces(),
            'standardCapacity' => TransportRoute::STANDARD_CAPACITY,
            'groupQuoteMessage' => TransportRoute::GROUP_QUOTE_MESSAGE,
            'selectedRoute' => $selection ? $pricing->card($selection) : null,
            'terms' => $pricing->terms(),
            'submissionKey' => (string) Str::uuid(),
            'photoCredits' => json_decode(file_get_contents(public_path('images/transfers/CREDITS.json')), true, flags: JSON_THROW_ON_ERROR),
            'today' => now('Africa/Dar_es_Salaam')->toDateString(),
        ]);
    }

    public function estimate(Request $request, TransferPricing $pricing): JsonResponse
    {
        return response()->json($pricing->estimate($request->validate($this->pricingRules() + ['has_special_requests' => ['sometimes', 'boolean']])))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, TransferPricing $pricing): RedirectResponse
    {
        $validated = $request->validate([
            ...$this->pricingRules(),
            'submission_key' => ['required', 'uuid'],
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'min:7', 'max:40', 'regex:/^[0-9+()\-\s]+$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'hotel_name' => ['nullable', 'string', 'max:190'],
            'travel_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now('Africa/Dar_es_Salaam')->toDateString()],
            'pickup_time' => ['required', 'date_format:H:i'],
            'return_date' => ['exclude_unless:transfer_type,round-trip', 'required', 'date_format:Y-m-d', 'after_or_equal:travel_date'],
            'return_time' => ['exclude_unless:transfer_type,round-trip', 'required', 'date_format:H:i'],
            'flight_number' => ['nullable', 'string', 'max:60'],
            'return_flight_number' => ['exclude_unless:transfer_type,round-trip', 'nullable', 'string', 'max:60'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'max:0'],
        ]);

        $phone = preg_replace('/[^0-9]/', '', $validated['phone']);
        $phone = str_starts_with($phone, '00') ? substr($phone, 2) : $phone;
        if (! preg_match('/^[1-9][0-9]{6,14}$/', $phone)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['phone' => 'Enter your phone number with the international country code.']);
        }
        if (($validated['return_date'] ?? null) === $validated['travel_date'] && $validated['return_time'] <= $validated['pickup_time']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['return_time' => 'Choose a return time after the first pickup.']);
        }

        $type = $validated['transfer_type'];
        $existing = TransportRequest::withTrashed()->where('submission_key', $validated['submission_key'])->first();
        if ($existing) {
            return $this->repeat($existing, $phone);
        }

        $snapshot = $pricing->estimate($validated);
        $line = $snapshot['lines'][0] ?? null;
        $estimate = $snapshot['subtotal_minor'] === null ? null : $snapshot['subtotal_minor'] / 100;
        $attributes = array_replace(Arr::except($validated, ['transfer_type', 'custom_location', 'consent', 'website']), [
            'pickup_location' => $snapshot['pickup_location'],
            'destination' => $snapshot['destination'],
            'phone' => $phone,
            'service_type' => Str::slug(TransferPricing::TYPE_LABELS[$type]),
            'trip_type' => $type === 'round-trip' ? 'return' : 'one-way',
            'airport_direction' => match ($type) { 'arrival', 'layover' => 'arrival', 'departure' => 'departure', 'round-trip' => in_array($line['type'] ?? null, ['arrival', 'departure'], true) ? $line['type'] : null, default => null },
            'transport_route_id' => $line['route_id'] ?? null,
            'vehicle_category' => $line['vehicle_category'] ?? 'to-be-confirmed',
            'vehicle_capacity' => $line['capacity'] ?? null,
            'estimated_price' => $estimate,
            'estimated_currency' => $estimate === null ? null : 'USD',
            'price_breakdown' => $snapshot,
            'quote_inclusions' => $snapshot['terms']['inclusions'] ?? null,
            'status' => 'new',
        ]);

        for ($attempt = 0; ; $attempt++) {
            try {
                $transfer = TransportRequest::query()->create($attributes + [
                    'reference' => 'TRN-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
                ]);
                break;
            } catch (UniqueConstraintViolationException $error) {
                $existing = TransportRequest::withTrashed()->where('submission_key', $validated['submission_key'])->first();
                if ($existing) {
                    return $this->repeat($existing, $phone);
                }
                if ($attempt >= 4) {
                    throw $error;
                }
            }
        }

        $this->sendSubmissionEmail(new NewWebsiteSubmission(
            heading: 'New Transfer Request',
            reference: $transfer->reference,
            details: [
                'Customer' => $transfer->full_name, 'Email' => $transfer->email, 'Phone / WhatsApp' => $transfer->phone,
                'Service' => TransferPricing::TYPE_LABELS[$type], 'Route' => $transfer->pickup_location.' → '.$transfer->destination,
                'Hotel' => $transfer->hotel_name, 'Travel date' => $transfer->travel_date->toDateString(),
                'Pickup time' => $transfer->pickup_time, 'Flight' => $transfer->flight_number,
                'Return date' => $transfer->return_date?->toDateString(), 'Return time' => $transfer->return_time,
                'Return flight' => $transfer->return_flight_number, 'Passengers' => $transfer->passengers,
                'Luggage' => $transfer->luggage, 'Child seats' => $transfer->child_seats,
                'Estimated subtotal' => $estimate === null ? 'Custom quote required' : 'USD '.number_format($estimate, 2),
                'To confirm' => implode('; ', $snapshot['outstanding']),
                'Special requests' => $transfer->notes,
            ],
            replyToAddress: $transfer->email,
            replyToName: $transfer->full_name,
        ));

        Inertia::flash('bookingAnalytics', 'transfer');

        return $this->acknowledge($transfer);
    }

    public function success(TransportRequest $transportRequest): Response
    {
        abort_unless(in_array($transportRequest->status, ['confirmed', 'completed'], true)
            && ($transportRequest->quote_amount ?? $transportRequest->estimated_price) !== null, 404);

        return Inertia::render('TransportSuccess', [
            'booking' => [
                'reference' => $transportRequest->reference,
                'route' => $transportRequest->pickup_location.' → '.$transportRequest->destination,
                'travelDate' => $transportRequest->travel_date->format('F j, Y'),
                'pickupTime' => $transportRequest->pickup_time ? substr($transportRequest->pickup_time, 0, 5) : null,
                'returnDate' => $transportRequest->return_date?->format('F j, Y'),
                'returnTime' => $transportRequest->return_time ? substr($transportRequest->return_time, 0, 5) : null,
                'rentalMode' => $transportRequest->rentalModeLabel(),
                'passengers' => $transportRequest->passengers,
                'luggage' => $transportRequest->luggage,
                'vehicle' => $transportRequest->isRental() ? $transportRequest->vehicle_type : str($transportRequest->vehicle_category)->replace('-', ' ')->title()->toString(),
                'price' => (float) ($transportRequest->quote_amount ?? $transportRequest->estimated_price),
                'currency' => $transportRequest->quote_currency ?? $transportRequest->estimated_currency ?? 'USD',
                'voucherUrl' => URL::temporarySignedRoute('transport.voucher', now()->addMonths(6), ['transportRequest' => $transportRequest]),
            ],
        ]);
    }

    private function pricingRules(): array
    {
        return [
            'transfer_type' => ['required', Rule::in(array_keys(TransferPricing::TYPE_LABELS))],
            'pickup_location' => ['required', 'string', 'max:190'],
            'destination' => ['required', 'string', 'max:190'],
            'custom_location' => ['sometimes', 'boolean'],
            'passengers' => ['required', 'integer', 'between:1,100'],
            'luggage' => ['required', 'integer', 'between:0,100'],
            'child_seats' => ['required', 'integer', 'between:0,20', 'lte:passengers'],
            'pickup_time' => ['nullable', 'date_format:H:i'],
            'return_time' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function repeat(TransportRequest $transfer, string $phone): RedirectResponse
    {
        abort_unless(! $transfer->trashed() && $transfer->phone === $phone, 409);

        return $this->acknowledge($transfer);
    }

    private function acknowledge(TransportRequest $transfer): RedirectResponse
    {
        return to_route('transport.index')->with('transport_request', [
            'reference' => $transfer->reference,
            'route' => $transfer->pickup_location.' → '.$transfer->destination,
            'date' => $transfer->travel_date->format('F j, Y'),
            'passengers' => $transfer->passengers,
            'estimatedPrice' => $transfer->estimated_price === null ? null : (float) $transfer->estimated_price,
            'estimatedCurrency' => $transfer->estimated_currency,
            'outstanding' => $transfer->price_breakdown['outstanding'] ?? [],
        ]);
    }
}
