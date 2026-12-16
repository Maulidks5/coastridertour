<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Support\BookingQuote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class BookingQuoteAcceptanceController extends Controller
{
    public function __invoke(Booking $booking, int $revision, BookingQuote $quotes): RedirectResponse
    {
        abort_unless($booking->tour->experience_type === 'safari', 404);
        DB::transaction(fn () => $quotes->accept(Booking::query()->lockForUpdate()->findOrFail($booking->id), $revision, null));

        return redirect()->to(URL::temporarySignedRoute('bookings.success', now()->addDays(7), ['booking' => $booking]));
    }
}
