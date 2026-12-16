<?php

namespace App\Support;

use App\Models\Booking;
use Illuminate\Validation\ValidationException;

class BookingQuote
{
    public function accept(Booking $booking, int $revision, ?int $actor): void
    {
        $quote = $booking->quote();

        if ($booking->accepted_quote_revision === $revision) {
            return;
        }

        if (! $quote || $quote['revision'] !== $revision || $booking->quote_status !== 'sent'
            || $quote['valid_until'] < today()->toDateString()
            || ! in_array($booking->status, ['pending', 'contacted'], true)) {
            throw ValidationException::withMessages(['quote' => 'This quote is unavailable, expired or has been replaced.']);
        }

        $booking->accepted_quote_revision = $revision;
        $booking->quote_status = 'accepted';
        $booking->recordEvent('Quote accepted', $actor, ['revision' => $revision]);
        $booking->save();
    }

    public function pdf(array $quote): string
    {
        return app(BookingVoucher::class)->render('pdf.booking-quote', ['quote' => $quote]);
    }
}
