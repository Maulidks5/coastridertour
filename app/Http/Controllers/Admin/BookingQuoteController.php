<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendBookingQuote;
use App\Models\Booking;
use App\Support\BookingQuote;
use App\Support\ZanzibarPricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class BookingQuoteController extends Controller
{
    public function store(Request $request, Booking $booking, ZanzibarPricing $pricing): RedirectResponse
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'valid_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'currency' => ['required', Rule::in(['USD', 'TZS', 'EUR', 'GBP'])],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.description' => ['required', 'string', 'max:160'],
            'items.*.amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
            'recipient' => ['nullable', 'email', 'max:190'],
            'inclusions' => ['required', 'string', 'max:3000'],
            'exclusions' => ['nullable', 'string', 'max:3000'],
            'terms' => ['nullable', 'string', 'max:3000'],
        ]);

        DB::transaction(function () use ($booking, $request, $data, $pricing): void {
            $booking = $this->openQuotation($booking);
            $revisions = $booking->quote_revisions ?? [];
            if ((int) $data['revision'] !== count($revisions) || in_array($booking->quote_status, ['queued', 'accepted'], true)) {
                throw ValidationException::withMessages(['quote' => 'Refresh the booking. This revision has changed or is locked.']);
            }

            $items = array_map(fn ($item) => [
                'description' => $item['description'],
                'amount_minor' => (int) round($item['amount'] * 100),
            ], $data['items']);
            $amount = array_sum(array_column($items, 'amount_minor'));
            if ($amount < 100) {
                throw ValidationException::withMessages(['items' => 'The total must be at least one currency unit.']);
            }

            $vehicleRequirements = $pricing->verifiedVehicleRequirements($booking);
            $revision = count($revisions) + 1;
            $booking->quote_revisions = [...$revisions, [
                'revision' => $revision,
                'reference' => $booking->reference,
                'guest' => $booking->full_name,
                'recipient' => $data['recipient'] ?? $booking->email,
                'tour' => $booking->tour->title,
                'vehicle_requirements' => $vehicleRequirements,
                'enquiry_pricing_snapshot' => $booking->enquiry_options['pricing_snapshot'] ?? null,
                'service_label' => $booking->enquiry_options !== null ? 'Zanzibar tour' : 'Safari',
                'date' => $booking->travel_date->toDateString(),
                'adults' => $booking->adults,
                'children' => $booking->children,
                'valid_until' => $data['valid_until'],
                'currency' => $data['currency'],
                'amount_minor' => $amount,
                'items' => $items,
                'inclusions' => $data['inclusions'],
                'exclusions' => $data['exclusions'] ?? null,
                'terms' => $data['terms'] ?? null,
            ]];
            $booking->quote_status = 'draft';
            $booking->quoted_price = $amount / 100;
            $booking->quoted_currency = $data['currency'];
            $booking->recordEvent('Quote drafted', $request->user()->id, ['revision' => $revision]);
            $booking->save();
        });

        return back()->with('success', 'Quote draft saved.');
    }

    public function send(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:1'],
            'resend' => ['sometimes', 'boolean'],
        ]);
        $actor = $request->user()->id;

        $revision = DB::transaction(function () use ($booking, $data, $actor): int {
            $booking = $this->openQuotation($booking);
            $quote = $booking->quote();
            if (! $quote || $quote['revision'] !== (int) $data['revision'] || ! $quote['recipient']
                || $quote['valid_until'] < today()->toDateString()
                || ! in_array($booking->quote_status, ['draft', 'failed', 'sent'], true)
                || ($booking->quote_status === 'sent' && empty($data['resend']))) {
                throw ValidationException::withMessages(['send' => 'Refresh the booking and check the current quote, expiry and recipient.']);
            }

            $booking->quote_status = 'queued';
            $booking->recordEvent('Quote queued', $actor, ['revision' => $quote['revision'], 'recipient' => $quote['recipient']]);
            $booking->save();
            return $quote['revision'];
        });

        try {
            SendBookingQuote::dispatch($booking->id, $revision, $actor)->afterCommit();
        } catch (\Throwable $error) {
            report($error);
            (new SendBookingQuote($booking->id, $revision, $actor))->failed($error);

            return back()->withErrors(['send' => 'The quote could not be dispatched. Check the mail queue and retry.']);
        }

        return back()->with('success', 'Quote queued for email delivery.');
    }

    public function pdf(Booking $booking, int $revision, BookingQuote $quotes): Response
    {
        $quote = $booking->quote($revision);
        abort_unless($booking->usesQuotationWorkflow() && $quote, 404);

        return response($quotes->pdf($quote), headers: ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store']);
    }

    public function accept(Request $request, Booking $booking, BookingQuote $quotes): RedirectResponse
    {
        $data = $request->validate(['revision' => ['required', 'integer', 'min:1']]);
        DB::transaction(fn () => $quotes->accept($this->openQuotation($booking), (int) $data['revision'], $request->user()->id));

        return back()->with('success', 'Guest acceptance recorded.');
    }

    private function openQuotation(Booking $booking): Booking
    {
        $current = Booking::query()->lockForUpdate()->findOrFail($booking->id);
        abort_unless($current->usesQuotationWorkflow(), 404);
        if (! in_array($current->status, ['pending', 'contacted'], true)) {
            throw ValidationException::withMessages(['quote' => 'Quotes can only be managed before booking confirmation.']);
        }

        return $current;
    }
}
