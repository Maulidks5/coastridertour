<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Mail\BookingConfirmationMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());
        $archived = $request->boolean('archived');
        $service = $request->string('service')->toString();
        $attention = $request->string('attention')->toString();

        return Inertia::render('Admin/Bookings/Index', [
            'stats' => [
                'pending' => Booking::where('status', 'pending')->count(),
                'confirmed' => Booking::where('status', 'confirmed')->count(),
                'upcoming' => Booking::whereDate('travel_date', '>=', today())
                    ->whereNotIn('status', ['completed', 'cancelled'])->count(),
                'completed' => Booking::where('status', 'completed')->count(),
            ],
            'bookings' => Booking::query()
                ->when($archived, fn ($query) => $query->onlyTrashed())
                ->with('tour:id,title,experience_type')
                ->when($service === 'safari', fn ($query) => $query->whereRelation('tour', 'experience_type', 'safari'))
                ->when($service === 'tour', fn ($query) => $query->whereHas('tour', fn ($tour) => $tour->where('experience_type', '!=', 'safari')))
                ->when($attention === 'quotes', fn ($query) => $query->whereIn('status', ['pending', 'contacted'])->whereIn('quote_status', ['draft', 'sent', 'failed', 'accepted']))
                ->when($attention === 'follow-up', fn ($query) => $query->whereIn('status', ['pending', 'contacted'])->where('follow_up_at', '<=', now()))
                ->when($status, fn ($query) => $query->where('status', $status))
                ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('full_name', 'like', "%{$search}%")
                        ->orWhere('whatsapp', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                }))
                ->latest()
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Booking $booking): array => [
                    'reference' => $booking->reference,
                    'fullName' => $booking->full_name,
                    'whatsapp' => $booking->whatsapp,
                    'email' => $booking->email,
                    'tour' => $booking->acceptedQuote()['tour'] ?? $booking->tour->title,
                    'isSafari' => $booking->tour->experience_type === 'safari',
                    'travelDate' => $booking->travel_date->format('M j, Y'),
                    'guests' => $booking->adults + $booking->children,
                    'hotel' => $booking->hotel,
                    'requests' => $booking->special_requests,
                    'status' => $booking->status,
                    'createdAt' => $booking->created_at->format('M j, Y H:i'),
                ]),
            'activeStatus' => $status ?: null,
            'filters' => ['search' => $search, 'archived' => $archived, 'service' => $service ?: null, 'attention' => $attention ?: null],
            'statuses' => ['pending', 'contacted', 'confirmed', 'completed', 'cancelled'],
            'canPermanentlyDelete' => $request->user()?->role === 'super_admin',
            'canManageSafaris' => $request->user()?->can('manage-bookings') ?? false,
        ]);
    }

    public function show(Request $request, Booking $booking): Response
    {
        $booking->load('tour:id,title,slug,cover_image_path,experience_type');
        $isSafari = $booking->tour->experience_type === 'safari';

        return Inertia::render('Admin/Bookings/Show', [
            'booking' => [
                'reference' => $booking->reference,
                'fullName' => $booking->full_name,
                'email' => $booking->email,
                'whatsapp' => $booking->whatsapp,
                'travelDate' => $booking->travel_date->format('F j, Y'),
                'adults' => $booking->adults,
                'children' => $booking->children,
                'childrenAges' => $booking->children_ages ?? [],
                'bookingType' => $booking->booking_type,
                'pickupZone' => $booking->pickup_zone,
                'preferredContact' => $booking->preferred_contact,
                'estimatedPrice' => $booking->estimated_price ? (float) $booking->estimated_price : null,
                'estimatedCurrency' => $booking->estimated_currency,
                'hotel' => $booking->hotel,
                'specialRequests' => $booking->special_requests,
                'adminNotes' => $booking->admin_notes,
                'status' => $booking->status,
                'isSafari' => $isSafari,
                'canManage' => $request->user()?->can('manage-bookings') ?? false,
                'quoteStatus' => $booking->quote_status,
                'quotes' => $booking->quote_revisions ?? [],
                'payment' => $booking->paymentSummary(),
                'payments' => $booking->payment_entries ?? [],
                'events' => array_reverse($booking->workflow_events ?? []),
                'followUpAt' => $booking->follow_up_at?->format('Y-m-d\TH:i'),
                'followUpUserId' => $booking->follow_up_user_id,
                'history' => $isSafari ? $this->customerHistory($booking) : [],
                'team' => $isSafari ? User::query()->where('is_admin', true)->where('is_active', true)->orderBy('name')->get(['id', 'name']) : [],
                'inclusions' => $isSafari ? $booking->tour->inclusions()->where('is_included', true)->pluck('label')->join("\n") : '',
                'exclusions' => $isSafari ? $booking->tour->inclusions()->where('is_included', false)->pluck('label')->join("\n") : '',
                'quotedPrice' => $booking->quoted_price ? (float) $booking->quoted_price : null,
                'quotedCurrency' => $booking->quoted_currency,
                'source' => $booking->source,
                'createdAt' => $booking->created_at->format('F j, Y \a\t H:i'),
                'contactedAt' => $booking->contacted_at?->format('F j, Y \a\t H:i'),
                'confirmedAt' => $booking->confirmed_at?->format('F j, Y \a\t H:i'),
                'cancelledAt' => $booking->cancelled_at?->format('F j, Y \a\t H:i'),
                'feedbackUrl' => $booking->status === 'completed'
                    ? URL::signedRoute('feedback.create', ['booking' => $booking->reference])
                    : null,
                'voucherUrl' => $booking->hasConfirmedVoucher()
                    ? URL::temporarySignedRoute('bookings.voucher', now()->addMonths(6), ['booking' => $booking])
                    : null,
                'tour' => [
                    'title' => $booking->tour->title,
                    'slug' => $booking->tour->slug,
                    'image' => $booking->tour->cover_image_path,
                ],
            ],
            'statuses' => $isSafari ? [$booking->status, ...$this->transitions($booking->status)] : ['pending', 'contacted', 'confirmed', 'completed', 'cancelled'],
        ]);
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(['pending', 'contacted', 'confirmed', 'completed', 'cancelled'])],
            'admin_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'follow_up_at' => ['sometimes', 'nullable', 'date_format:Y-m-d\TH:i'],
            'follow_up_user_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')->where('is_admin', true)->where('is_active', true)],
            'quoted_price' => ['sometimes', 'nullable', 'numeric', 'min:1', 'max:99999999'],
            'quoted_currency' => ['sometimes', 'nullable', 'required_with:quoted_price', Rule::in(['USD', 'TZS', 'EUR', 'GBP'])],
        ]);

        DB::transaction(function () use ($booking, $validated, $request): void {
            $booking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $confirming = ($validated['status'] ?? null) === 'confirmed' && $booking->status !== 'confirmed';
            $isSafari = $booking->tour->experience_type === 'safari';
            $actor = $request->user()->id;

            if ($isSafari) {
                unset($validated['quoted_price'], $validated['quoted_currency']);
                $next = $validated['status'] ?? $booking->status;
                if ($next !== $booking->status) {
                    abort_unless($request->user()->can('manage-bookings') || $next === 'contacted', 403);
                    if (! in_array($next, $this->transitions($booking->status), true)) {
                        throw ValidationException::withMessages(['status' => 'This status change is unavailable.']);
                    }
                    if ($confirming && ! $booking->acceptedQuote()) {
                        throw ValidationException::withMessages(['status' => 'Record acceptance of the current quote before confirming.']);
                    }
                    if ($booking->quote_status === 'queued') {
                        throw ValidationException::withMessages(['status' => 'Wait for the queued quote to finish before changing this status.']);
                    }

                    $booking->recordEvent('Status changed', $actor, ['from' => $booking->status, 'to' => $next]);
                }
                if (array_key_exists('admin_notes', $validated) && $validated['admin_notes'] !== $booking->admin_notes) {
                    $booking->recordEvent('Internal notes updated', $actor, ['previous_notes' => $booking->admin_notes]);
                }
                if (array_key_exists('follow_up_at', $validated) || array_key_exists('follow_up_user_id', $validated)) {
                    $previousAt = $booking->follow_up_at?->format('Y-m-d\TH:i');
                    $previousOwner = $booking->follow_up_user_id;
                    $booking->fill(\Illuminate\Support\Arr::only($validated, ['follow_up_at', 'follow_up_user_id']));
                    if ($previousAt !== $booking->follow_up_at?->format('Y-m-d\TH:i') || $previousOwner != $booking->follow_up_user_id) {
                        $booking->recordEvent('Follow-up updated', $actor, ['due_at' => $booking->follow_up_at?->toIso8601String(), 'assigned_to' => $booking->follow_up_user_id]);
                    }
                }
            }


            if (isset($validated['status']) && $validated['status'] !== $booking->status) {
                $validated['contacted_at'] = $validated['status'] === 'contacted'
                    ? ($booking->contacted_at ?? now())
                    : $booking->contacted_at;
                $validated['confirmed_at'] = $validated['status'] === 'confirmed'
                    ? ($booking->confirmed_at ?? now())
                    : $booking->confirmed_at;
                $validated['cancelled_at'] = $validated['status'] === 'cancelled'
                    ? ($booking->cancelled_at ?? now())
                    : $booking->cancelled_at;
            }

            unset($validated['follow_up_at'], $validated['follow_up_user_id']);
            $booking->fill($validated);
            if ($confirming && ($booking->quoted_price ?? $booking->estimated_price) === null) {
                throw ValidationException::withMessages(['quoted_price' => 'Enter a final price before confirming this booking.']);
            }
            $booking->save();

            $recipient = $booking->acceptedQuote()['recipient'] ?? $booking->email;
            if ($confirming && $recipient) {
                $voucherUrl = URL::temporarySignedRoute('bookings.voucher', now()->addMonths(6), ['booking' => $booking]);
                Mail::to($recipient)->queue((new BookingConfirmationMail($booking, $voucherUrl))->afterCommit());
            }
        });

        return back()->with('success', "Booking {$booking->reference} updated.");
    }

    public function destroy(Request $request, Booking $booking): RedirectResponse
    {
        $reference = $booking->reference;
        DB::transaction(function () use ($request, $booking): void {
            $current = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            if ($current->tour->experience_type === 'safari') {
                abort_unless($request->user()->can('manage-bookings'), 403);
                if ($current->quote_status === 'queued') {
                    throw ValidationException::withMessages(['quote' => 'Wait for quote delivery before archiving.']);
                }
                $current->recordEvent('Booking archived', $request->user()->id);
                $current->save();
            }
            $current->delete();
        });

        return redirect()->route('admin.bookings.index')->with('success', "Booking {$reference} archived.");
    }

    public function restore(Request $request, string $reference): RedirectResponse
    {
        DB::transaction(function () use ($request, $reference): void {
            $booking = Booking::onlyTrashed()->where('reference', $reference)->lockForUpdate()->firstOrFail();
            if ($booking->tour->experience_type === 'safari') {
                abort_unless($request->user()->can('manage-bookings'), 403);
                $booking->recordEvent('Booking restored', $request->user()->id);
            }
            $booking->restore();
        });

        return back()->with('success', "Booking {$reference} restored.");
    }

    public function forceDestroy(Request $request, string $reference): RedirectResponse
    {
        abort_unless($request->user()?->role === 'super_admin', 403);
        $booking = Booking::onlyTrashed()->where('reference', $reference)->firstOrFail();
        abort_if($booking->tour->experience_type === 'safari', 403);
        $booking->forceDelete();

        return back()->with('success', "Booking {$reference} permanently deleted.");
    }
    private function transitions(string $status): array
    {
        return match ($status) {
            'pending' => ['contacted', 'confirmed', 'cancelled'],
            'contacted' => ['confirmed', 'cancelled'],
            'confirmed' => ['completed', 'cancelled'],
            default => [],
        };
    }

    private function customerHistory(Booking $booking): array
    {
        $phone = preg_replace('/[^0-9]/', '', $booking->whatsapp);
        $phone = str_starts_with($phone, '00') ? substr($phone, 2) : $phone;
        $phoneColumn = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(whatsapp,'+',''),' ',''),'-',''),'(',''),')','')";

        return Booking::query()->whereKeyNot($booking->id)
            ->where(function ($query) use ($booking, $phone, $phoneColumn) {
                $query->whereRaw("$phoneColumn IN (?, ?)", [$phone, '00'.$phone]);
                if ($booking->email) {
                    $query->orWhereRaw('LOWER(email) = ?', [mb_strtolower($booking->email)]);
                }
            })->with('tour:id,title')->latest()->limit(15)->get()
            ->map(fn (Booking $previous) => [
                'reference' => $previous->reference,
                'tour' => $previous->tour->title,
                'status' => $previous->status,
                'date' => $previous->travel_date->toDateString(),
            ])->all();
    }
}
