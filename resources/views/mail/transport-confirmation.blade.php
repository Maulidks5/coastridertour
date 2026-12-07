<x-mail::message>
# Your {{ $booking->isRental() ? 'car hire' : 'transfer' }} is confirmed

Hello {{ $booking->full_name }},

Your {{ $booking->isRental() ? 'car hire' : 'private transfer' }} with **Coast Rider Tour Company Limited** is confirmed.

**Reference:** {{ $booking->reference }}  
**Route:** {{ $booking->pickup_location }} → {{ $booking->destination }}  
**Travel date:** {{ $booking->travel_date->format('F j, Y') }}  
**Passengers:** {{ $booking->passengers }}  
**Vehicle:** {{ $booking->isRental() ? $booking->vehicle_type : str($booking->vehicle_category)->replace('-', ' ')->title() }}

@if($booking->isRental())
**Hire option:** {{ $booking->rentalModeLabel() }}

**Pickup time:** {{ substr($booking->pickup_time, 0, 5) }}

**Return date and time:** {{ $booking->return_date?->format('F j, Y') }} at {{ substr($booking->return_time, 0, 5) }}
@endif

**Total due on arrival:** {{ $booking->quote_currency ?? $booking->estimated_currency ?? 'USD' }} {{ number_format((float) ($booking->quote_amount ?? $booking->estimated_price), 2) }}

Your voucher is attached. Keep it on your phone and show it {{ $booking->isRental() ? 'at collection' : 'to your driver' }}. Payment is due on arrival.

<x-mail::button :url="$voucherUrl">
Open voucher
</x-mail::button>

Thanks,<br>
Coast Rider Tour Company Limited
</x-mail::message>
