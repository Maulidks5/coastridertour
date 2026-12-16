<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookingPaymentController extends Controller
{
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999'],
            'method' => ['required', Rule::in(['cash', 'card', 'bank transfer', 'mobile money', 'other'])],
            'reference' => ['required', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($request, $booking, $data): void {
            $current = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            abort_unless($current->tour->experience_type === 'safari', 404);
            $entries = $current->payment_entries ?? [];
            $reference = mb_strtolower(trim($data['reference']));
            if (collect($entries)->contains(fn ($entry) => mb_strtolower($entry['reference']) === $reference)) {
                throw ValidationException::withMessages(['reference' => 'This payment reference is already recorded.']);
            }

            $summary = $current->paymentSummary();
            $amount = (int) round($data['amount'] * 100);
            if (! $current->hasConfirmedVoucher() || ! $summary['currency'] || $amount > $summary['balance_minor']) {
                throw ValidationException::withMessages(['amount' => 'The payment must fit within the balance of a confirmed booking.']);
            }

            $entry = [
                'amount_minor' => $amount,
                'currency' => $summary['currency'],
                'method' => $data['method'],
                'reference' => trim($data['reference']),
                'recorded_at' => now()->toIso8601String(),
                'user_id' => $request->user()->id,
            ];
            $current->payment_entries = [...$entries, $entry];
            $current->recordEvent('Payment recorded', $request->user()->id, $entry);
            $current->save();
        });

        return back()->with('success', 'Payment recorded.');
    }
}
