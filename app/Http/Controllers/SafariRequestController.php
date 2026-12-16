<?php

namespace App\Http\Controllers;

use App\Mail\NewWebsiteSubmission;
use App\Models\Booking;
use App\Models\Tour;
use App\Support\SendsSubmissionEmail;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SafariRequestController extends Controller
{
    use SendsSubmissionEmail;

    public function create(Request $request, Tour $tour): Response
    {
        abort_unless($tour->is_published && $tour->experience_type === 'safari', 404);

        return Inertia::render('Safaris/Request', [
            'submissionKey' => (string) Str::uuid(),
            'tour' => $tour->only(['slug', 'title', 'duration', 'departure_location', 'location', 'price', 'currency', 'cover_image_path']),
            'defaults' => [
                'date' => $request->string('date')->toString(),
                'adults' => min(30, max(1, $request->integer('adults', 2))),
                'children' => min(20, max(0, $request->integer('children', 0))),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tour_slug' => ['required', 'string', 'max:180'],
            'submission_key' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'whatsapp' => ['required', 'string', 'min:7', 'max:40', 'regex:/^\+?[0-9()\-\s]+$/'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'adults' => ['required', 'integer', 'min:1', 'max:30'],
            'children' => ['required', 'integer', 'min:0', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'max:0'],
        ]);

        $tour = Tour::query()->published()->where('experience_type', 'safari')->where('slug', $data['tour_slug'])->firstOrFail();

        $phone = preg_replace('/[^0-9]/', '', $data['whatsapp']);
        $phone = str_starts_with($phone, '00') ? substr($phone, 2) : $phone;
        if (! preg_match('/^[1-9][0-9]{6,14}$/', $phone)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['whatsapp' => 'Enter your number with its international country code.']);
        }

        $attributes = [
            'booking_type' => 'shared',
            'estimated_price' => null,
            'estimated_currency' => null,
            'submission_key' => $data['submission_key'],
            'full_name' => $data['name'],
            'email' => $data['email'],
            'whatsapp' => $phone,
            'preferred_contact' => 'email',
            'travel_date' => $data['start_date'],
            'adults' => $data['adults'],
            'children' => $data['children'],
            'children_ages' => [],
            'pickup_zone' => $tour->departure_location ? Str::snake($tour->departure_location) : 'not_sure',
            'special_requests' => $data['notes'] ?? null,
            'status' => 'pending',
            'source' => 'website',
        ];

        for ($attempt = 0; ; $attempt++) {
            try {
                $booking = $tour->bookings()->create($attributes + ['reference' => $this->newReference()]);
                break;
            } catch (UniqueConstraintViolationException $error) {
                $existing = Booking::withTrashed()->where('submission_key', $data['submission_key'])->first();
                if ($existing) {
                    abort_if($existing->trashed() || $existing->tour_id != $tour->id
                        || strcasecmp($existing->email, $data['email']) !== 0, 409);

                    return $this->acknowledge($existing);
                }
                if ($attempt >= 4) {
                    throw $error;
                }
            }
        }

        $this->sendSubmissionEmail(new NewWebsiteSubmission(
            heading: 'New Safari Quote Request',
            reference: $booking->reference,
            details: [
                'Safari' => $tour->title,
                'Guest' => $booking->full_name,
                'Email' => $booking->email,
                'Phone / WhatsApp' => $booking->whatsapp,
                'Departure' => $tour->departure_location ?? 'To be arranged',
                'Preferred travel date' => $data['start_date'],
                'Guests' => $data['adults'].' adult(s), '.$data['children'].' child(ren)',
                'Special requests' => $data['notes'] ?? 'None',
            ],
            replyToAddress: $booking->email,
            replyToName: $booking->full_name,
        ));

        return $this->acknowledge($booking);
    }

    private function acknowledge(Booking $booking): RedirectResponse
    {
        return redirect()->to(URL::temporarySignedRoute('bookings.success', now()->addDays(7), ['booking' => $booking]));
    }

    private function newReference(): string
    {
        do {
            $reference = 'SAF-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (Booking::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }
}
