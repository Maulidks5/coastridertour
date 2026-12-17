<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Tour;
use App\Mail\NewWebsiteSubmission;
use App\Support\SendsSubmissionEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    use SendsSubmissionEmail;
    public function create(Tour $tour): Response|RedirectResponse
    {
        abort_unless($tour->is_published && ! in_array($tour->experience_type, ['safari', 'kilimanjaro'], true), 404);

        if ($tour->usesZanzibarQuotation()) {
            return to_route('tours.request', ['tour' => $tour, ...request()->only('date', 'adults', 'children')]);
        }

        if ((float) $tour->price <= 0) {
            return redirect()->route('contact', ['tour' => $tour->slug]);
        }

        return Inertia::render('Bookings/Create', [
            'tour' => [
                'id' => $tour->id,
                'slug' => $tour->slug,
                'title' => $tour->title,
                'description' => $tour->excerpt,
                'duration' => $tour->duration,
                'location' => $tour->location,
                'price' => (float) $tour->price,
                'currency' => $tour->currency,
                'pricing' => $this->pricing($tour),
                'pickupDetails' => $tour->pickup_details,
                'image' => $tour->cover_image_path ?: '/images/experiences/hero-zanzibar.webp',
            ],
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $data = collect($request->validated())->except(['consent', 'website'])->all();
        $tour = Tour::query()->published()->whereNotIn('experience_type', ['safari', 'kilimanjaro'])->findOrFail($data['tour_id']);

        abort_if($tour->usesZanzibarQuotation(), 422, 'Please request a quote for this tour.');
        abort_if((float) $tour->price <= 0, 422, 'Please contact us for a quote for this tour.');

        $available = $data['booking_type'] === 'shared' ? $tour->shared_available : $tour->private_available;
        if (! $available) {
            throw ValidationException::withMessages(['booking_type' => 'This tour style is not currently available.']);
        }

        $estimate = $this->estimate($tour, $data);
        if ($estimate === null && ($tour->per_adult_rates || $tour->fixedGroupGuestLimit())) {
            throw ValidationException::withMessages(['adults' => 'Please contact us for a quote for this group size.']);
        }
        $booking = $tour->bookings()->create([
            ...$data,
            'estimated_price' => $estimate,
            'estimated_currency' => $estimate !== null ? $tour->currency : null,
            'quoted_price' => null,
            'quoted_currency' => null,
            'reference' => $this->newReference(),
            'status' => 'pending',
            'source' => 'website',
        ]);

        $this->sendSubmissionEmail(new NewWebsiteSubmission(
            heading: 'New Tour Booking',
            reference: $booking->reference,
            details: [
                'Tour' => $tour->title,
                'Booking style' => str($booking->booking_type)->title()->toString(),
                'Customer' => $booking->full_name,
                'Email' => $booking->email,
                'WhatsApp' => $booking->whatsapp,
                'Travel date' => $booking->travel_date->format('F j, Y'),
                'Guests' => "{$booking->adults} adult(s), {$booking->children} child(ren)",
                'Children ages' => $booking->children_ages ?: 'None',
                'Pickup zone' => $booking->pickup_zone,
                'Hotel' => $booking->hotel,
                'Estimated price' => $booking->estimated_price ? "{$booking->estimated_currency} {$booking->estimated_price}" : 'Custom quote required',
                'Special requests' => $booking->special_requests,
            ],
            replyToAddress: $booking->email,
            replyToName: $booking->full_name,
        ));

        Inertia::flash('bookingAnalytics', 'tour');

        return redirect()->to(URL::temporarySignedRoute('bookings.success', now()->addDays(7), ['booking' => $booking]));
    }

    public function success(Booking $booking): Response
    {
        $booking->load('tour:id,title,slug,experience_type');
        $confirmed = $booking->hasConfirmedVoucher();
        $isSafari = $booking->tour->experience_type === 'safari';
        $hasVisibleQuote = $booking->quote_status === 'accepted'
            || ($booking->quote_status === 'sent' && (! $isSafari || in_array($booking->status, ['pending', 'contacted'], true)));
        $quote = $booking->usesQuotationWorkflow() && $hasVisibleQuote ? $booking->quote() : null;
        $canAccept = $quote && $booking->quote_status === 'sent' && $quote['valid_until'] >= today()->toDateString()
            && in_array($booking->status, ['pending', 'contacted'], true);

        return Inertia::render('Bookings/Success', [
            'booking' => [
                'reference' => $booking->reference,
                'tourTitle' => $booking->acceptedQuote()['tour'] ?? $booking->tour->title,
                'isSafari' => $isSafari,
                'payment' => $booking->paymentSummary(),
                'quote' => $quote ? \Illuminate\Support\Arr::except($quote, ['recipient', 'guest', 'enquiry_pricing_snapshot']) : null,
                'quoteStatus' => $quote ? $booking->quote_status : null,
                'acceptUrl' => $canAccept ? URL::temporarySignedRoute('bookings.quote.accept', now()->parse($quote['valid_until'])->endOfDay(), ['booking' => $booking, 'revision' => $quote['revision']]) : null,
                'tourSlug' => $booking->tour->slug,
                'travelDate' => $booking->travel_date->format('F j, Y'),
                'adults' => $booking->adults,
                'children' => $booking->children,
                'childrenAges' => $booking->children_ages ?? [],
                'bookingType' => $booking->booking_type,
                'pickupZone' => $booking->pickup_zone,
                'transferRequest' => $booking->enquiry_options['transfer'] ?? null,
                'pricingSnapshot' => $booking->enquiry_options['pricing_snapshot'] ?? null,
                'hotelLocation' => $booking->enquiry_options['hotel_location'] ?? null,
                'estimatedPrice' => $booking->estimated_price ? (float) $booking->estimated_price : null,
                'estimatedCurrency' => $booking->estimated_currency,
                'quotedPrice' => ((! $booking->usesQuotationWorkflow() || $confirmed) && $booking->quoted_price) ? (float) $booking->quoted_price : null,
                'quotedCurrency' => $booking->quoted_currency,
                'status' => $booking->status,
                'voucherUrl' => $confirmed ? URL::temporarySignedRoute('bookings.voucher', now()->addMonths(6), ['booking' => $booking]) : null,
            ],
        ]);
    }


    private function pricing(Tour $tour): array
    {
        return [
            'sharedAvailable' => $tour->shared_available,
            'sharedAdultPrice' => $tour->shared_adult_price !== null ? (float) $tour->shared_adult_price : ($tour->price > 0 ? (float) $tour->price : null),
            'sharedGroupAdultPrice' => $tour->shared_group_adult_price !== null ? (float) $tour->shared_group_adult_price : null,
            'sharedChildPrice' => $tour->shared_child_price !== null ? (float) $tour->shared_child_price : null,
            'sharedInfantPrice' => $tour->shared_infant_price !== null ? (float) $tour->shared_infant_price : null,
            'privateAvailable' => $tour->private_available,
            'privateTiers' => [
                ['min' => 1, 'max' => 2, 'price' => $tour->private_1_2_price !== null ? (float) $tour->private_1_2_price : null],
                ['min' => 3, 'max' => 4, 'price' => $tour->private_3_4_price !== null ? (float) $tour->private_3_4_price : null],
                ['min' => 5, 'max' => 6, 'price' => $tour->private_5_6_price !== null ? (float) $tour->private_5_6_price : null],
                ['min' => 7, 'max' => 10, 'price' => $tour->private_7_10_price !== null ? (float) $tour->private_7_10_price : null],
            ],
            'privateChildSupplement' => $tour->private_child_supplement !== null ? (float) $tour->private_child_supplement : null,
            'largeGroupQuote' => $tour->large_group_quote,
                'perAdultRates' => $tour->per_adult_rates,
                'fixedGroupGuestLimit' => $tour->fixedGroupGuestLimit(),
        ];
    }

    private function estimate(Tour $tour, array $data): ?float
    {
        if ($rates = $tour->per_adult_rates) {
            $adults = $data['adults'];
            $ages = $data['children_ages'] ?? [];
            if ($adults + count($ages) > $rates['maxGuests']) {
                return null;
            }

            $infants = count(array_filter($ages, fn ($age) => (int) $age <= 2));

            return $rates['adults'][min($adults, 4) - 1] * $adults
                + $rates['child'] * (count($ages) - $infants)
                + $rates['infant'] * $infants;
        }

        if ($data['booking_type'] === 'shared') {
            $adultPrice = $tour->shared_adult_price ?? ($tour->price > 0 ? $tour->price : null);
            if ($adultPrice === null) return null;
            $ages = $data['children_ages'] ?? [];
            $infants = count(array_filter($ages, fn ($age) => (int) $age <= 3));
            $children = count($ages) - $infants;
            $payingGuests = $data['adults'] + $children;
            if ($payingGuests >= 6 && $tour->shared_group_adult_price !== null) {
                $adultPrice = $tour->shared_group_adult_price;
            }
            if ($children > 0 && $tour->shared_child_price === null) return null;
            if ($infants > 0 && $tour->shared_infant_price === null) return null;
            return ((float) $adultPrice * $data['adults'])
                + ((float) ($tour->shared_child_price ?? 0) * $children)
                + ((float) ($tour->shared_infant_price ?? 0) * $infants);
        }

        $guests = $data['adults'] + $data['children'];
        $base = match (true) {
            $guests <= 2 => $tour->private_1_2_price,
            $guests <= 4 => $tour->private_3_4_price,
            $guests <= 6 => $tour->private_5_6_price,
            $guests <= 10 => $tour->private_7_10_price,
            default => null,
        };
        if ($base === null) return null;

        return (float) $base + ((float) ($tour->private_child_supplement ?? 0) * $data['children']);
    }
    private function newReference(): string
    {
        do {
            $reference = 'CRT-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (Booking::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
