<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlightEnquiry extends Model
{
    public const STATUSES = [
        'new' => 'New',
        'quoted' => 'Quoted',
        'awaiting_payment' => 'Awaiting payment',
        'paid' => 'Paid',
        'ticket_issued' => 'Ticket issued',
        'closed' => 'Closed',
    ];

    public const CABINS = [
        'economy' => 'Economy',
        'premium_economy' => 'Premium economy',
        'business' => 'Business',
        'first' => 'First',
    ];

    protected $fillable = [
        'reference', 'name', 'email', 'phone', 'origin', 'destination', 'trip_type',
        'departure_date', 'return_date', 'adults', 'children', 'infants', 'cabin',
        'notes', 'status', 'quote_total', 'quote_currency', 'quote_expires_at',
        'quote_details', 'booking_reference', 'ticket_details', 'admin_notes',
    ];

    protected function casts(): array
    {
        return ['departure_date' => 'date:Y-m-d', 'return_date' => 'date:Y-m-d', 'quote_expires_at' => 'datetime', 'quote_total' => 'decimal:2'];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }
}
