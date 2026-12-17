<?php

namespace App\Jobs;

use App\Mail\BookingQuoteMail;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

class SendBookingQuote implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $bookingId, public int $revision, public int $actor) {}

    public function handle(): void
    {
        DB::transaction(function (): void {
            $booking = Booking::query()->lockForUpdate()->find($this->bookingId);
            $quote = $booking?->quote();
            if (! $quote || $quote['revision'] !== $this->revision || $booking->quote_status !== 'queued') {
                return;
            }

            if (! in_array($booking->status, ['pending', 'contacted'], true) || $quote['valid_until'] < today()->toDateString()) {
                $this->recordOutcome($booking, 'failed');
                return;
            }

            $url = URL::temporarySignedRoute('bookings.success', now()->parse($quote['valid_until'])->endOfDay(), ['booking' => $booking]);
            Mail::to($quote['recipient'])->send(new BookingQuoteMail($quote, $url));
            $this->recordOutcome($booking, 'sent');
        });
    }

    public function failed(?Throwable $error): void
    {
        DB::transaction(function (): void {
            $booking = Booking::withTrashed()->lockForUpdate()->find($this->bookingId);
            if ($booking && $booking->quote_status === 'queued' && $booking->quote()['revision'] === $this->revision) {
                $this->recordOutcome($booking, 'failed');
            }
        });
    }

    private function recordOutcome(Booking $booking, string $status): void
    {
        $booking->quote_status = $status;
        $booking->recordEvent($status === 'sent' ? 'Quote sent' : 'Quote delivery failed', $this->actor, [
            'revision' => $this->revision, 'recipient' => $booking->quote()['recipient'],
        ]);
        $booking->save();
    }
}
