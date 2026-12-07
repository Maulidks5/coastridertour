<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FlightEnquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FlightEnquiryController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->validate(['status' => ['nullable', Rule::in(array_keys(FlightEnquiry::STATUSES))]]);
        $status = $filter['status'] ?? null;

        return Inertia::render('Admin/Flights/Index', [
            'enquiries' => FlightEnquiry::query()
                ->select('reference', 'name', 'origin', 'destination', 'departure_date', 'status')
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest('id')->paginate(25)->withQueryString(),
            'statuses' => FlightEnquiry::STATUSES,
            'status' => $status,
        ]);
    }

    public function show(FlightEnquiry $flight): Response
    {
        return Inertia::render('Admin/Flights/Show', [
            'flight' => $flight->toArray() + [
                'cabin_label' => FlightEnquiry::CABINS[$flight->cabin],
                'quote_expiry_input' => $flight->quote_expires_at?->format('Y-m-d\TH:i'),
            ],
            'statuses' => FlightEnquiry::STATUSES,
        ]);
    }

    public function update(Request $request, FlightEnquiry $flight): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(FlightEnquiry::STATUSES))],
            'quote_total' => ['nullable', 'required_if:status,quoted,awaiting_payment,paid,ticket_issued', 'required_with:quote_currency', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'quote_currency' => ['nullable', 'required_with:quote_total', 'regex:/^[A-Z]{3}$/'],
            'quote_expires_at' => ['nullable', 'required_if:status,quoted,awaiting_payment', 'date_format:Y-m-d\TH:i'],
            'quote_details' => ['nullable', 'required_if:status,quoted,awaiting_payment', 'string', 'max:5000'],
            'booking_reference' => ['nullable', 'required_if:status,ticket_issued', 'string', 'max:40'],
            'ticket_details' => ['nullable', 'required_if:status,ticket_issued', 'string', 'max:3000'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $flight->update($data);

        return back()->with('success', "Flight enquiry {$flight->reference} updated.");
    }
}
