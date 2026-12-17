<?php

namespace App\Http\Controllers;

use App\Mail\NewWebsiteSubmission;
use App\Http\Requests\ZanzibarTravelRequest;
use App\Support\ZanzibarPricing;
use Illuminate\Http\JsonResponse;
use App\Models\Booking;
use App\Models\Tour;
use App\Support\SendsSubmissionEmail;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SafariRequestController extends Controller
{
    use SendsSubmissionEmail;

    public function create(Request $request, Tour $tour): Response
    {
        $zanzibar = $request->route('service') === 'zanzibar';
        abort_unless($tour->is_published && ! $tour->archived_at && ($zanzibar ? $tour->usesZanzibarQuotation() : $tour->experience_type === 'safari'), 404);
        $safariRates = $zanzibar ? [] : $tour->safariRates();
        $experience = $request->string('experience')->toString();

        return Inertia::render('Safaris/Request', [
            'zanzibar' => $zanzibar,
            'pricingPolicy' => $zanzibar ? ZanzibarPricing::publicPolicy($tour) : null,
            'safariRates' => $safariRates,
            'submissionKey' => (string) Str::uuid(),
            'tour' => array_replace(
                $tour->only(['slug', 'title', 'duration', 'departure_location', 'location', 'price', 'currency', 'cover_image_path', 'pricing_unit']),
                $zanzibar ? [] : ['price' => $tour->safariStartingPrice()],
            ),
            'defaults' => [
                'date' => $request->string('date')->toString(),
                'adults' => min(30, max(1, $request->integer('adults', 2))),
                'children' => $zanzibar ? min(20, max(0, $request->integer('children', 0))) : 0,
                ...($zanzibar ? [
                    'infants' => min(20, max(0, $request->integer('infants', 0))),
                    'ages' => array_values(array_slice($request->array('ages'), 0, 40)),
                    'adult_ages' => array_values(array_slice($request->array('adult_ages'), 0, 30)),
                    'experience' => $tour->pricing_unit === 'group' || $request->string('experience', 'shared')->toString() === 'private' ? 'private' : 'shared',
                    'transfer' => $request->string('transfer', 'none')->toString(),
                    'hotel_location' => $request->string('hotel_location')->toString(),
                    'hotel' => $request->string('hotel')->limit(150, '')->toString(),
                    'dropoff_location' => $request->string('dropoff_location')->toString(),
                    'vehicles' => min(50, max(1, $request->integer('vehicles', 1))),
                    'extras' => array_values(array_slice($request->array('extras'), 0, 15)),
                ] : ['experience' => array_key_exists($experience, $safariRates) ? $experience : array_key_first($safariRates)]),
            ],
        ]);
    }

    public function estimate(Request $request, Tour $tour, ZanzibarPricing $pricing): JsonResponse
    {
        abort_unless($tour->is_published && ! $tour->archived_at && $tour->usesZanzibarQuotation(), 404);
        $input = $request->validate(ZanzibarTravelRequest::rules($request, $tour));

        return response()->json($pricing->estimate($tour, $input))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, ZanzibarPricing $pricing): RedirectResponse
    {
        $zanzibar = $request->route('service') === 'zanzibar';
        $slug = $request->validate(['tour_slug' => ['required', 'string', 'max:180']])['tour_slug'];
        $tour = Tour::query()->published()->where('slug', $slug)->firstOrFail();
        abort_unless($zanzibar ? $tour->usesZanzibarQuotation() : $tour->experience_type === 'safari', 404);
        $quad = $zanzibar && $tour->pricing_unit === 'quad';
        $safariRates = $zanzibar ? [] : $tour->safariRates();

        $data = $request->validate([
            'submission_key' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'whatsapp' => ['required', 'string', 'min:7', 'max:40', 'regex:/^\+?[0-9()\-\s]+$/'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'adults' => ['required', 'integer', 'min:1', 'max:30'],
            'children' => [$zanzibar ? 'required' : 'sometimes', 'integer', 'min:0', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'max:0'],
            ...($zanzibar ? ZanzibarTravelRequest::rules($request, $tour, true) : [
                'experience' => ['sometimes', 'required', Rule::in(array_keys($safariRates))],
            ]),
        ]);

        $existing = Booking::withTrashed()->where('submission_key', $data['submission_key'])->first();
        if ($existing) {
            return $this->repeatedEnquiry($existing, $tour, $data['email']);
        }

        $party = (int) $data['adults'] + (int) ($data['children'] ?? 0) + (int) ($data['infants'] ?? 0);
        $hasVehicles = $zanzibar && ($quad || ! empty($data['vehicles']));
        if ($hasVehicles && (! isset($data['participants']) || (int) $data['participants'] !== $party)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['participants' => 'Enter the total number of adult and younger travelers.']);
        }

        $snapshot = $zanzibar ? $pricing->estimate($tour, $data) : null;
        $experience = $snapshot['experience'] ?? $data['experience'] ?? array_key_first($safariRates) ?? 'shared';
        $safariRate = $safariRates[$experience] ?? null;
        $safariSubtotal = $safariRate === null ? null : (int) round($safariRate * 100) * $party;
        $subtotal = $snapshot['subtotal_minor'] ?? $safariSubtotal;
        if ($snapshot && ! empty($data['activity_request'])) {
            $snapshot['outstanding'][] = 'Additional activity request';
        }
        $options = $zanzibar ? [
            'pricing_unit' => $tour->pricing_unit,
            'transfer' => ZanzibarPricing::includesTransport($tour) ? 'included' : $data['transfer'],
            'hotel_location' => $data['hotel_location'] ?? null,
            'dropoff_location' => $data['dropoff_location'] ?? null,
            'dropoff_details' => $data['dropoff_details'] ?? null,
            'dietary' => $data['dietary'] ?? null,
            'activity_request' => $data['activity_request'] ?? null,
            'vehicles' => $data['vehicles'] ?? null,
            'participants' => $data['participants'] ?? null,
            'pricing_snapshot' => $snapshot,
        ] : null;

        $phone = preg_replace('/[^0-9]/', '', $data['whatsapp']);
        $phone = str_starts_with($phone, '00') ? substr($phone, 2) : $phone;
        if (! preg_match('/^[1-9][0-9]{6,14}$/', $phone)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['whatsapp' => 'Enter your number with its international country code.']);
        }

        $attributes = [
            'booking_type' => $experience,
            'enquiry_options' => $options,
            'hotel' => $data['hotel'] ?? null,
            'estimated_price' => $subtotal === null ? null : $subtotal / 100,
            'estimated_currency' => $subtotal === null ? null : $tour->currency,
            'submission_key' => $data['submission_key'],
            'full_name' => $data['name'],
            'email' => $data['email'],
            'whatsapp' => $phone,
            'preferred_contact' => 'email',
            'travel_date' => $data['start_date'],
            'adults' => $zanzibar ? $data['adults'] : $party,
            'children' => ZanzibarPricing::includesTransport($tour) ? (int) $data['children'] : count($snapshot['ages'] ?? []),
            'children_ages' => $snapshot['ages'] ?? [],
            'pickup_zone' => $tour->departure_location ? Str::snake($tour->departure_location) : 'not_sure',
            'special_requests' => $data['notes'] ?? null,
            'status' => 'pending',
            'source' => 'website',
        ];

        for ($attempt = 0; ; $attempt++) {
            try {
                $booking = $tour->bookings()->create($attributes + ['reference' => $this->newReference($zanzibar ? 'CRT' : 'SAF')]);
                break;
            } catch (UniqueConstraintViolationException $error) {
                $existing = Booking::withTrashed()->where('submission_key', $data['submission_key'])->first();
                if ($existing) {
                    return $this->repeatedEnquiry($existing, $tour, $data['email']);
                }
                if ($attempt >= 4) {
                    throw $error;
                }
            }
        }

        $this->sendSubmissionEmail(new NewWebsiteSubmission(
            heading: $zanzibar ? 'New Zanzibar Tour Quote Request' : 'New Safari Quote Request',
            reference: $booking->reference,
            details: [
                ($zanzibar ? 'Zanzibar tour' : 'Safari') => $tour->title,
                'Guest' => $booking->full_name,
                'Email' => $booking->email,
                'Phone / WhatsApp' => $booking->whatsapp,
                'Departure' => $tour->departure_location ?? 'To be arranged',
                'Preferred travel date' => $data['start_date'],
                'Guests' => $zanzibar ? $data['adults'].' adult(s), '.$data['children'].' child(ren)' : $party.' traveller(s)',
                'Experience requested' => ucfirst($booking->booking_type),
                ...($zanzibar ? [
                    'Transfer requested' => str_replace('_', ' ', $options['transfer']),
                    'Hotel' => $booking->hotel,
                    'Hotel location' => $options['hotel_location'],
                    'Dietary requirements' => $options['dietary'],
                    'Drop-off' => $options['dropoff_details'] ?? $options['dropoff_location'],
                    'Additional activity' => $options['activity_request'],
                    'Estimated subtotal' => isset($snapshot['subtotal_minor']) ? $tour->currency.' '.number_format($snapshot['subtotal_minor'] / 100, 2) : ZanzibarPricing::PENDING,
                    'Outstanding charges' => implode(', ', $snapshot['outstanding']),
                    'Quad participants' => $options['participants'],
                    'Quads requested' => $options['vehicles'],
                ] : [
                    'Estimated total' => $subtotal === null ? 'To be confirmed' : $tour->currency.' '.number_format($subtotal / 100, 2),
                ]),
                'Special requests' => $data['notes'] ?? 'None',
            ],
            replyToAddress: $booking->email,
            replyToName: $booking->full_name,
        ));

        Inertia::flash('bookingAnalytics', $zanzibar ? 'tour' : 'safari');

        return $this->acknowledge($booking);
    }

    private function repeatedEnquiry(Booking $booking, Tour $tour, string $email): RedirectResponse
    {
        abort_if($booking->trashed() || $booking->tour_id != $tour->id
            || strcasecmp((string) $booking->email, $email) !== 0, 409);

        return $this->acknowledge($booking);
    }

    private function acknowledge(Booking $booking): RedirectResponse
    {
        return redirect()->to(URL::temporarySignedRoute('bookings.success', now()->addDays(7), ['booking' => $booking]));
    }

    private function newReference(string $prefix): string
    {
        do {
            $reference = $prefix.'-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (Booking::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }
}
